<?php
/**
 * Conversão em lote das fotos da Biblioteca de Mídia.
 *
 * - "Faltam" é sempre contado no banco na hora: JPG e PNG da Biblioteca que ainda não viraram
 *   WebP, menos as que já falharam (listadas à parte, com o motivo).
 * - Com a tela aberta, o navegador pede uma rodada curta atrás da outra. Com a tela fechada, a
 *   fila em segundo plano continua o serviço.
 * - Se for apagar o original, só começa com a confirmação marcada, conferida no servidor.
 *
 * @package ML_Media_Master
 */

if (!defined('ABSPATH')) {
        exit;
}

final class MLMM_Lote {
        const NONCE  = 'mlmm_lote';
        const ESTADO = 'mlmm_lote_estado'; // Quem escreve: os botões e o fim do lote.
        const FEITAS = 'mlmm_lote_feitas'; // Quem escreve: só quem tem a trava da conversão.
        const FALHAS = 'mlmm_lote_falhas';
        const RODADA = 12; // segundos

        /** @var ML_Media_Master|null */
        private static $plugin = null;

        public static function boot(ML_Media_Master $plugin): void {
                self::$plugin = $plugin;
                add_action('wp_ajax_mlmm_lote', [__CLASS__, 'ajax']);
        }

        /* ------------------------------------------------------------------ dados */

        /** Lê direto do banco: outra aba ou a fila podem ter mudado o valor agora. */
        private static function ler(string $nome): array {
                wp_cache_delete($nome, 'options');
                $valor = get_option($nome, []);

                return is_array($valor) ? $valor : [];
        }

        private static function estado(): array {
                return array_merge(['status' => 'novo', 'apagar' => 0, 'motivo' => ''], self::ler(self::ESTADO));
        }

        private static function mudar_estado(array $mudanca): void {
                update_option(self::ESTADO, array_merge(self::estado(), $mudanca), false);
        }

        public static function rodando(): bool {
                return 'rodando' === self::estado()['status'];
        }

        /** @return array<int, int> Todas as fotos JPG e PNG da Biblioteca. */
        private static function fotos(): array {
                global $wpdb;
                $ids = $wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_status <> 'trash' AND post_mime_type IN ('image/jpeg', 'image/jpg', 'image/png') ORDER BY ID ASC");

                /** Permite deixar fotos fora do lote. */
                return array_values(array_map('intval', (array) apply_filters('mlmm_lote_ids', array_map('intval', (array) $ids))));
        }

        /** @return array{0: array<int, int>, 1: array<int, string>} pendentes e falhas que ainda existem. */
        private static function separar(): array {
                $fotos = self::fotos();
                $falhas = array_intersect_key(self::ler(self::FALHAS), array_flip($fotos));

                return [array_values(array_filter($fotos, static fn(int $id): bool => !isset($falhas[$id]))), $falhas];
        }

        /* --------------------------------------------------------------- conversão */

        /** Converte até acabar o tempo. Quem chama já tem a trava da conversão. */
        public static function converter(int $segundos): void {
                $inicio = time();
                [$pendentes] = self::separar();
                $feitas = (int) (self::ler(self::FEITAS)['n'] ?? 0);

                foreach ($pendentes as $i => $id) {
                        if ($i > 0 && time() - $inicio >= $segundos) {
                                return;
                        }
                        $estado = self::estado();
                        if ('rodando' !== $estado['status']) {
                                return;
                        }
                        $impede = self::$plugin->batch_blocker();
                        if ('' === $impede && !empty(self::$plugin->get_settings()['delete_original']) && empty($estado['apagar'])) {
                                $impede = 'A opção "Remover original" foi ligada depois que o lote começou. Confirme para continuar.';
                        }
                        if ('' !== $impede) {
                                self::mudar_estado(['status' => 'pausado', 'motivo' => $impede]);
                                return;
                        }

                        clean_post_cache($id);
                        if (!in_array(strtolower((string) get_post_mime_type($id)), ['image/jpeg', 'image/jpg', 'image/png'], true)) {
                                continue; // convertida agora mesmo por outro caminho.
                        }

                        // Anota antes de converter: se o servidor derrubar o processo nesta foto, o lote
                        // segue nas outras em vez de cair nela para sempre.
                        $falhas = self::ler(self::FALHAS);
                        $falhas[$id] = 'O servidor interrompeu a conversão desta foto (pode ser grande demais para a memória dele).';
                        update_option(self::FALHAS, $falhas, false);

                        $motivo = self::$plugin->batch_convert($id);

                        $falhas = self::ler(self::FALHAS);
                        if ('' === $motivo) {
                                unset($falhas[$id]);
                                update_option(self::FEITAS, ['n' => ++$feitas], false);
                        } else {
                                $falhas[$id] = $motivo;
                        }
                        update_option(self::FALHAS, $falhas, false);
                }

                if (self::rodando()) {
                        self::mudar_estado(['status' => 'concluido', 'motivo' => '']);
                }
        }

        /* ------------------------------------------------------------------ painel */

        /** @return array<string, mixed> */
        private static function resumo(): array {
                [$pendentes, $falhas] = self::separar();
                $estado = self::estado();
                $faltam = count($pendentes);
                $feitas = (int) (self::ler(self::FEITAS)['n'] ?? 0);
                $total = $faltam + $feitas + count($falhas);
                $lista = [];
                foreach (array_slice($falhas, 0, 100, true) as $id => $motivo) {
                        $arquivo = (string) get_post_meta($id, '_wp_attached_file', true);
                        $lista[] = [
                                'nome'   => '' !== $arquivo ? wp_basename($arquivo) : 'Foto ' . $id,
                                'motivo' => (string) $motivo,
                                'link'   => (string) get_edit_post_link($id, 'raw'),
                        ];
                }

                return [
                        'status'   => $estado['status'],
                        'motivo'   => $estado['motivo'],
                        'faltam'   => $faltam,
                        'feitas'   => $feitas,
                        'falhas'   => count($falhas),
                        'pct'      => $total > 0 ? (int) floor(100 * ($total - $faltam) / $total) : 100,
                        'lista'    => $lista,
                        'apagar'   => !empty(self::$plugin->get_settings()['delete_original']),
                        'bloqueio' => MLMM_License::is_locked() ? 'Ative a licença (ou comece o teste grátis) para converter em lote.' : self::$plugin->batch_blocker(),
                        'confirmado' => !empty($estado['apagar']),
                        'ocupado'  => false,
                ];
        }

        public static function ajax(): void {
                if (!current_user_can('manage_options') || !check_ajax_referer(self::NONCE, 'nonce', false)) {
                        wp_send_json_error(['mensagem' => 'Sua sessão terminou. Recarregue a página e tente de novo.'], 403);
                }

                $op = sanitize_key(wp_unslash((string) ($_POST['op'] ?? 'estado')));
                $ocupado = false;

                if ('pausar' === $op) {
                        if (self::rodando()) {
                                self::mudar_estado(['status' => 'pausado', 'motivo' => '']);
                        }
                } elseif (in_array($op, ['iniciar', 'continuar', 'refazer'], true)) {
                        self::comecar($op);
                } elseif ('passo' === $op && self::rodando()) {
                        if (self::$plugin->batch_lock()) {
                                if (function_exists('set_time_limit')) {
                                        @set_time_limit(180);
                                }
                                self::converter(self::RODADA);
                                self::$plugin->batch_unlock();
                        } else {
                                $ocupado = true;
                        }
                }

                wp_send_json_success(array_merge(self::resumo(), ['ocupado' => $ocupado]));
        }

        private static function comecar(string $op): void {
                if (MLMM_License::is_locked()) {
                        wp_send_json_error(['mensagem' => MLMM_License::locked_message()], 403);
                }
                $impede = self::$plugin->batch_blocker();
                if ('' !== $impede) {
                        wp_send_json_error(['mensagem' => $impede], 409);
                }
                if (self::rodando()) {
                        return;
                }

                $apagar = !empty(self::$plugin->get_settings()['delete_original']);
                $ja_confirmou = 'continuar' === $op && !empty(self::estado()['apagar']);
                if ($apagar && !$ja_confirmou && '1' !== (string) ($_POST['confirmo'] ?? '')) {
                        wp_send_json_error(['mensagem' => 'Marque a confirmação: as fotos originais serão apagadas e não têm volta.', 'confirmar' => true], 409);
                }

                if ('refazer' === $op) {
                        delete_option(self::FALHAS);
                }
                if ('continuar' !== $op) {
                        update_option(self::FEITAS, ['n' => 0], false);
                }
                self::mudar_estado(['status' => 'rodando', 'apagar' => $apagar ? 1 : 0, 'motivo' => '']);

                // Se a tela for fechada, a fila em segundo plano assume.
                if (!wp_next_scheduled(MLMM_Agendador::HOOK)) {
                        wp_schedule_single_event(time() + 60, MLMM_Agendador::HOOK);
                }
        }

        public static function render(ML_Media_Master $plugin): void {
                unset($plugin);
                $r = self::resumo();
                echo '<div class="mlmm-card" id="mlmm-lote" data-estado="' . esc_attr((string) wp_json_encode($r)) . '">';
                echo '<div class="mlmm-card-header"><div><h2>Conversão em lote</h2><p class="mlmm-muted">Converte de uma vez as fotos JPG e PNG que já estavam na Biblioteca de Mídia. Pode pausar quando quiser. Se você fechar esta tela, a conversão continua em segundo plano.</p></div></div>';

                echo '<div class="mlmm-counters">';
                foreach (['faltam' => 'Faltam converter', 'feitas' => 'Convertidas neste lote', 'falhas' => 'Não convertidas'] as $chave => $rotulo) {
                        echo '<div><small>' . esc_html($rotulo) . '</small><span data-lote="' . esc_attr($chave) . '">' . esc_html(number_format_i18n((int) $r[$chave])) . '</span></div>';
                }
                echo '<div><small>Foto original</small><span data-lote="original">' . ($r['apagar'] ? 'Será apagada' : 'Fica guardada') . '</span></div>';
                echo '</div>';

                echo '<div class="mlmm-progress" role="progressbar" aria-label="Andamento da conversão" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr((string) $r['pct']) . '"><div style="width:' . esc_attr((string) $r['pct']) . '%"></div></div>';
                echo '<p class="mlmm-lote-status" data-lote="mensagem" role="status" aria-live="polite"></p>';

                echo '<div class="mlmm-lote-warning" data-lote="aviso" hidden><strong>As fotos originais serão apagadas.</strong> Depois de conferir cada WebP, o JPG ou PNG original sai do servidor e não tem volta. Faça uma cópia antes, se quiser guardar. Para manter os originais, desligue "Remover original" em Configurações.';
                echo '<label class="mlmm-check"><input type="checkbox" id="mlmm-lote-confirmo"> <span>Entendi que os originais não podem ser recuperados</span></label></div>';

                echo '<div class="mlmm-license-actions">';
                echo '<button type="button" class="button button-primary" data-lote-op="iniciar" hidden>Começar conversão</button>';
                echo '<button type="button" class="button button-primary" data-lote-op="continuar" hidden>Continuar</button>';
                echo '<button type="button" class="button" data-lote-op="pausar" hidden>Pausar</button>';
                echo '<button type="button" class="button" data-lote-op="refazer" hidden>Tentar de novo as não convertidas</button>';
                echo '</div>';

                echo '<div data-lote="lista" hidden><h3>Fotos não convertidas</h3><p class="mlmm-muted">Estas fotos continuam como estavam no site.</p><table class="widefat"><thead><tr><th>Foto</th><th>Motivo</th></tr></thead><tbody></tbody></table></div>';
                echo '</div>';
        }
}
