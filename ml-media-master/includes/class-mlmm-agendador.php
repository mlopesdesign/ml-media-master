<?php
/**
 * Fila que anda mesmo sem o agendador do WordPress.
 *
 * Mesma solução do ML Instagram Feed Pro 1.0.5: se a tarefa da fila está atrasada (agendador
 * desligado sem tarefa no servidor, ou chamada interna bloqueada), ela roda depois que a página
 * já foi entregue ao visitante, com trava e limite de tempo. Onde o servidor não permite
 * entregar a página antes, roda só no painel: visitante nunca espera.
 *
 * @package ML_Media_Master
 */

if (!defined('ABSPATH')) {
        exit;
}

final class MLMM_Agendador {
        const HOOK   = 'mlmm_process_webp_queue';
        const TRAVA  = 'mlmm_agendador_trava';
        const ULTIMA = 'mlmm_agendador_ultima';
        const VISTO  = 'mlmm_agendador_visto';

        /** Atraso a partir do qual o agendador é considerado parado. */
        const ATRASO = 5 * MINUTE_IN_SECONDS;

        public static function boot(): void {
                add_action('init', [__CLASS__, 'talvez_socorrer'], 99);
        }

        /** Horário marcado para a próxima rodada da fila (0 = nenhuma). */
        private static function marcada(): int {
                return (int) wp_next_scheduled(self::HOOK);
        }

        /** O modo de socorro rodou nas últimas 24 horas? */
        public static function em_socorro(): bool {
                return time() - (int) get_option(self::ULTIMA, 0) < DAY_IN_SECONDS;
        }

        public static function parado(): bool {
                $marcada = self::marcada();
                // Agendador já reconhecido como parado: não espera 5 minutos a cada rodada.
                $atraso = self::em_socorro() ? MINUTE_IN_SECONDS : self::ATRASO;

                return $marcada > 0 && $marcada <= time() - $atraso;
        }

        public static function talvez_socorrer(): void {
                if (wp_doing_cron() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST) || (defined('WP_CLI') && WP_CLI) || (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST)) {
                        return;
                }
                if ('GET' !== strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'))) {
                        return;
                }
                if (!self::solta_visitante() && !is_admin()) {
                        return;
                }
                if (!self::parado() || self::agendador_rodando() || !self::teve_chance()) {
                        return;
                }
                add_action('shutdown', [__CLASS__, 'socorrer'], 1000);
        }

        /**
         * O agendador do WordPress está rodando agora de verdade? A marca doing_cron não expira:
         * só vale se for recente e o atraso ainda for pequeno. Com a chamada interna bloqueada, o
         * WordPress regrava a marca a cada visita sem nunca rodar nada.
         */
        private static function agendador_rodando(): bool {
                $marca = get_transient('doing_cron');
                $limite = defined('WP_CRON_LOCK_TIMEOUT') ? (int) WP_CRON_LOCK_TIMEOUT : 60;
                if (!$marca || (float) $marca + $limite < microtime(true)) {
                        return false;
                }
                $marcada = self::marcada();

                // Já reconhecido como parado: 2 minutos bastam para saber que ele não vai acordar.
                return $marcada > 0 && $marcada > time() - (self::em_socorro() ? 2 : 15) * MINUTE_IN_SECONDS;
        }

        /**
         * Site com pouca visita tem tarefa atrasada sem o agendador estar parado: ele acorda nesta
         * mesma visita. Só é parado se a mesma tarefa continuar atrasada um minuto depois.
         */
        private static function teve_chance(): bool {
                if (self::em_socorro()) {
                        return true;
                }
                $marcada = self::marcada();
                $visto = get_option(self::VISTO, []);
                if (is_array($visto) && (int) ($visto['marcada'] ?? 0) === $marcada) {
                        return time() - (int) ($visto['em'] ?? 0) >= MINUTE_IN_SECONDS;
                }
                update_option(self::VISTO, ['marcada' => $marcada, 'em' => time()], false);

                return false;
        }

        public static function solta_visitante(): bool {
                return function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request');
        }

        /** Trava atômica: add_option só cria se não existir. Expira sozinha em 4 minutos. */
        private static function travar(): bool {
                $agora = time();
                if (add_option(self::TRAVA, $agora, '', false)) {
                        return true;
                }
                wp_cache_delete(self::TRAVA, 'options');
                $desde = (int) get_option(self::TRAVA, 0);
                if ($desde && $agora - $desde > 4 * MINUTE_IN_SECONDS) {
                        delete_option(self::TRAVA);
                        return (bool) add_option(self::TRAVA, $agora, '', false);
                }

                return false;
        }

        public static function socorrer(): void {
                if (self::agendador_rodando() || !self::travar()) {
                        return;
                }
                ignore_user_abort(true);
                // Site com sessão PHP: sem fechar, o próximo clique deste visitante esperaria a conversão.
                if (function_exists('session_status') && PHP_SESSION_ACTIVE === session_status()) {
                        session_write_close();
                }
                if (function_exists('fastcgi_finish_request')) {
                        fastcgi_finish_request();
                } elseif (function_exists('litespeed_finish_request')) {
                        litespeed_finish_request();
                }
                if (function_exists('set_time_limit')) {
                        @set_time_limit(180);
                }

                // Lê o agendamento de agora, não o do começo da página.
                wp_cache_delete('alloptions', 'options');
                wp_cache_delete('cron', 'options');
                $marcada = self::marcada();
                // Outro processo já tirou da lista: não roda em dobro.
                if ($marcada > 0 && $marcada <= time() && false !== wp_unschedule_event($marcada, self::HOOK)) {
                        update_option(self::ULTIMA, time(), false);
                        do_action(self::HOOK);
                }
                delete_option(self::TRAVA);
        }

        /** Aviso no painel: o dono do site fica sabendo que o agendador está parado. */
        public static function render_aviso(): void {
                if (!self::em_socorro()) {
                        return;
                }
                $fila = get_option('mlmm_webp_queue', []);
                $n = is_array($fila) ? count($fila) : 0;
                $como = self::solta_visitante()
                        ? 'A fila de fotos continua andando a cada visita ao site, sem deixar o visitante esperando.'
                        : 'A fila de fotos continua andando quando alguém abre o painel do WordPress.';
                $quantas = 0 === $n ? 'Nenhuma foto na fila agora.' : (1 === $n ? '1 foto na fila agora.' : number_format_i18n($n) . ' fotos na fila agora.');
                echo '<div class="mlmm-lock-notice" role="status"><strong>O agendador do WordPress está parado neste site.</strong> ' . esc_html($como . ' ' . $quantas . ' Para andar mais rápido, peça à hospedagem para ligar a tarefa agendada (wp-cron).') . '</div>';
        }
}
