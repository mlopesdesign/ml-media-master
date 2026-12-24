<?php
/**
 * Primeira ativação: pergunta o que fazer com a foto original.
 *
 * Instalação nova guarda o original e não toca nas fotos antigas antes da resposta. Site que
 * já usava o plugin não vê pergunta nenhuma e continua exatamente como estava, mesmo que nunca
 * tenha salvo as configurações (os valores dele são os padrões do arquivo principal).
 *
 * @package ML_Media_Master
 */

if (!defined('ABSPATH')) {
        exit;
}

final class MLMM_Primeira_Vez {
        /** 'antiga' (já usava), 'pendente' (nova, sem resposta) ou 'nova' (nova, respondida). */
        const ORIGEM = 'mlmm_origem';
        const CONFIG = 'ml_media_master_settings';
        const ABRIR  = 'mlmm_abrir_painel';
        const ACAO   = 'mlmm_primeira_escolha';

        /** Dados que só existem em site onde o plugin já funcionou (o uninstall.php apaga todos). */
        const RASTROS = [
                self::CONFIG,
                'ml_media_master_version_seen',
                'ml_media_master_license_state',
                'mlmm_webp_queue',
                'mlmm_webp_queue_failed',
                'mlmm_webp_queue_kept',
                'mlmm_webp_queue_deleted',
        ];

        public static function boot(): void {
                add_action('admin_init', [__CLASS__, 'marcar_existente'], 20);
                add_action('admin_init', [__CLASS__, 'abrir_painel'], 30);
                add_action('admin_post_' . self::ACAO, [__CLASS__, 'gravar_escolha']);
                add_action('admin_notices', [__CLASS__, 'lembrete']);
                add_action('wp_initialize_site', [__CLASS__, 'site_novo_da_rede'], 900);
        }

        /** Gancho de ativação. Atualizar o plugin não passa por aqui. */
        public static function ativar($rede = false): void {
                if (is_multisite() && $rede) {
                        foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $id) {
                                switch_to_blog((int) $id);
                                self::preparar_site();
                                restore_current_blog();
                        }
                        return;
                }
                if (self::preparar_site()) {
                        set_transient(self::ABRIR, get_current_user_id(), 5 * MINUTE_IN_SECONDS);
                }
        }

        /** Site criado numa rede onde o plugin já está ativo para todos. */
        public static function site_novo_da_rede($site): void {
                if (!is_object($site) || empty($site->blog_id)) {
                        return;
                }
                if (!function_exists('is_plugin_active_for_network')) {
                        require_once ABSPATH . 'wp-admin/includes/plugin.php';
                }
                if (!is_plugin_active_for_network('ml-media-master/ml-media-master.php')) {
                        return;
                }
                switch_to_blog((int) $site->blog_id);
                self::preparar_site();
                restore_current_blog();
        }

        /** @return bool true se este site é uma instalação nova. */
        private static function preparar_site(): bool {
                if (get_option(self::ORIGEM)) {
                        return false;
                }
                foreach (self::RASTROS as $nome) {
                        if (false !== get_option($nome, false)) {
                                update_option(self::ORIGEM, 'antiga');
                                return false;
                        }
                }
                add_option(self::CONFIG, [
                        'enabled'                     => 1,
                        'max_long_edge'               => 1280,
                        'target_min_kb'               => 150,
                        'target_max_kb'               => 200,
                        'webp_min_quality'            => 45,
                        'webp_max_quality'            => 90,
                        'delete_original'             => 0,
                        'disable_generated_sizes'     => 0,
                        'disable_wp_big_image_scale'  => 1,
                        'serve_existing_webp_uploads' => 1,
                        'allowed_mimes'               => ['image/jpeg', 'image/jpg', 'image/png'],
                ]);
                update_option(self::ORIGEM, 'pendente');

                return true;
        }

        /** Plugin em uso sem marca de origem: veio de uma versão anterior. Só anota. */
        public static function marcar_existente(): void {
                if (!get_option(self::ORIGEM)) {
                        update_option(self::ORIGEM, 'antiga');
                }
        }

        public static function aguardando(): bool {
                return 'pendente' === get_option(self::ORIGEM);
        }

        /** Logo depois de ativar, abre o painel na pergunta. */
        public static function abrir_painel(): void {
                // Linha de comando (WP-CLI) também passa por aqui: sair no redirecionamento calaria o comando.
                if (PHP_SAPI === 'cli' || (defined('WP_CLI') && WP_CLI) || 'GET' !== ($_SERVER['REQUEST_METHOD'] ?? '')) {
                        return;
                }
                if (wp_doing_ajax() || isset($_GET['activate-multi']) || !current_user_can('manage_options')) { // phpcs:ignore WordPress.Security.NonceVerification
                        return;
                }
                if ((int) get_transient(self::ABRIR) !== get_current_user_id()) {
                        return;
                }
                delete_transient(self::ABRIR);
                wp_safe_redirect(admin_url('admin.php?page=ml-media-master'));
                exit;
        }

        public static function lembrete(): void {
                $tela = function_exists('get_current_screen') ? get_current_screen() : null;
                if (!self::aguardando() || !current_user_can('manage_options') || !$tela || !in_array($tela->id, ['dashboard', 'plugins', 'upload'], true)) {
                        return;
                }
                echo '<div class="notice notice-warning"><p><strong>ML Media Master:</strong> falta escolher o que fazer com as fotos originais. Até lá, as originais ficam guardadas e as fotos antigas não são convertidas. <a href="' . esc_url(admin_url('admin.php?page=ml-media-master')) . '">Escolher agora</a></p></div>';
        }

        public static function render(): void {
                if (!self::aguardando()) {
                        return;
                }
                $url = esc_url(admin_url('admin-post.php'));
                echo '<section class="mlmm-card mlmm-first" aria-labelledby="mlmm-first-title">';
                echo '<h2 id="mlmm-first-title">Antes de começar: o que fazer com a foto original?</h2>';
                echo '<p>Cada foto vira um WebP de até 1280 px no lado maior (o tamanho muda em Configurações). Nenhuma foto antiga é convertida antes da sua resposta.</p>';
                echo '<div class="mlmm-grid mlmm-choice">';

                echo '<form method="post" action="' . $url . '" class="mlmm-choice-item is-recommended">';
                wp_nonce_field(self::ACAO);
                echo '<input type="hidden" name="action" value="' . esc_attr(self::ACAO) . '"><input type="hidden" name="escolha" value="guardar">';
                echo '<h3>Guardar o original <span class="mlmm-chip">Recomendado</span></h3>';
                echo '<p>O site mostra o WebP e o arquivo original continua no servidor. Ocupa mais espaço em disco.</p>';
                echo '<button type="submit" class="button button-primary">Guardar os originais</button>';
                echo '</form>';

                echo '<form method="post" action="' . $url . '" class="mlmm-choice-item">';
                wp_nonce_field(self::ACAO);
                echo '<input type="hidden" name="action" value="' . esc_attr(self::ACAO) . '"><input type="hidden" name="escolha" value="apagar">';
                echo '<h3>Apagar o original</h3>';
                echo '<p>Depois de conferir o WebP, o JPG ou PNG original é apagado do servidor. Economiza espaço, mas não tem volta.</p>';
                echo '<label class="mlmm-check"><input type="checkbox" name="entendi" value="1" required> <span>Entendi que os originais não podem ser recuperados</span></label>';
                echo '<button type="submit" class="button">Apagar os originais</button>';
                echo '</form>';

                echo '</div></section>';
        }

        public static function gravar_escolha(): void {
                if (!current_user_can('manage_options')) {
                        wp_die(esc_html('Permissão insuficiente.'));
                }
                check_admin_referer(self::ACAO);
                if (!self::aguardando()) {
                        MLMM_License::redirect_with_toast(false, 'Esta escolha já foi feita. Para mudar, use a opção "Remover original" em Configurações.', 'configuracoes');
                }

                $apagar = 'apagar' === sanitize_key(wp_unslash((string) ($_POST['escolha'] ?? '')));
                if ($apagar) {
                        if (empty($_POST['entendi'])) {
                                MLMM_License::redirect_with_toast(false, 'Para apagar os originais, marque a confirmação.', 'dashboard');
                        }
                        if (MLMM_License::is_locked()) {
                                MLMM_License::redirect_with_toast(false, MLMM_License::locked_message(), 'licenca');
                        }
                        $config = get_option(self::CONFIG, []);
                        $config = is_array($config) ? $config : [];
                        $config['delete_original'] = 1;
                        update_option(self::CONFIG, $config);
                }
                update_option(self::ORIGEM, 'nova');
                MLMM_License::redirect_with_toast(true, $apagar ? 'Escolha gravada: os originais serão apagados depois de conferido o WebP.' : 'Escolha gravada: os originais ficam guardados.', 'dashboard');
        }
}
