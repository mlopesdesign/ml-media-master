=== ML Media Master ===
Contributors: mlopesdesign
Tags: webp, images, optimize, media library, bulk convert
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 2.11.3
License: GPLv2 or later

Converte JPG, JPEG e PNG para WebP no envio, nas páginas e em lote. GIF nunca é convertido.

== Description ==

* Conversão automática no envio de fotos do WordPress e do ML Gallery Pro.
* Fotos antigas convertidas aos poucos, em segundo plano, ou de uma vez pela conversão em lote.
* Você escolhe: guardar ou apagar o arquivo original.
* O endereço antigo da foto continua funcionando.

== Installation ==

1. Em Plugins > Adicionar plugin, envie o arquivo ZIP e ative.
2. O painel abre com uma pergunta: guardar ou apagar as fotos originais.

== Changelog ==

= 2.11.3 =
* Avisos na tela (toasts) legiveis: sucesso em verde, erro em vermelho, texto com contraste.

= 2.11.2 =
* Corrigido: no WordPress 7.1 e 7.2, foto enviada pelo Chrome ou pelo Edge ficava com as miniaturas em JPG, e foto de celular em pé dava erro de tamanho no envio. Agora a foto e as miniaturas saem em WebP, como antes.
* Nada muda nas fotos que já estão no site.

= 2.11.1 =
* Corrigido: em instalação nova feita por linha de comando (WP-CLI), o primeiro comando depois de ativar saía em branco.

= 2.11.0 =
* Quem já usa o plugin: nada muda nas suas configurações.
* Instalação nova: o original fica guardado. O painel pergunta o que fazer com ele, e nenhuma foto antiga é convertida antes da resposta.
* Novo: conversão em lote da Biblioteca de Mídia. Mostra quantas faltam de verdade, dá para pausar e continuar, segue em segundo plano se a tela for fechada e lista as que não deram certo, com o motivo. Pede confirmação antes quando for apagar o original.
* Corrigido: em site com o agendador do WordPress desligado, a fila de fotos ficava parada. Agora ela anda com as visitas ao site, e o painel avisa.
* Corrigido: em WordPress instalado em subpasta, o endereço antigo da foto levava a uma página que não existe.
* Corrigido: com "Remover original" desligado, as fotos enviadas pelo ML Gallery Pro perdiam o original mesmo assim.
* Foto apagada de vez na Biblioteca leva junto o original guardado. Antes ele ficava esquecido no servidor.
* Páginas mais leves de montar: a troca dos endereços das fotos não se repete mais a cada bloco.
* Atualizações: quando a consulta principal ao GitHub é recusada, um caminho reserva encontra a versão nova.
* Licença: se o servidor de licenças estiver fora do ar, a licença continua valendo.
* Painel todo em português, em qualquer idioma do site, com nova identidade visual.

= Versões anteriores =

2.10.2 - Corrigido (crítico): o front-end podia cair com erro 500 ("Call to undefined function wp_tempnam()") e sobrecarregar o servidor, porque a troca de imagens por WebP convertia as imagens na hora, dentro da montagem de cada página, e repetia a cada visita as que falhavam. Agora o site só troca a URL quando o WebP já existe; o resto vai para uma fila convertida em segundo plano pelo WP-Cron (até 10 por vez, uma conversão por vez no servidor, no máximo 3 tentativas por imagem, progresso gravado imagem a imagem). Imagens da Biblioteca de Mídia seguem o mesmo caminho do upload: o principal e todos os tamanhos viram WebP, o banco passa a apontar para o WebP e os JPG/PNG são apagados depois que o WebP é conferido de verdade (abre sem erro) — inclusive nas imagens que já tinham WebP de versões antigas e no original guardado ao lado do "-scaled". Arquivos soltos na pasta de uploads também viram WebP e têm o JPG/PNG apagado (pedidos antigos ao .jpg/.png vão para o .webp). Uploads do ML Gallery Pro continuam convertidos e com o JPG/PNG apagado na hora do envio. GIF nunca é convertido. Um WebP que já existe com o mesmo nome e pertence a outra imagem, ou que não abre direito, nunca é apagado nem sobrescrito: aquela imagem simplesmente fica como está. Endereços com "../" para fora da pasta de uploads são ignorados. Nada foi removido: conversão no upload, ML Gallery Pro, troca de URLs e redirecionamento de uploads antigos continuam.
2.10.1 - Corrigido (crítico): com o plugin ativo sozinho, o site caía com erro fatal "Class ML_License_Client_V2 not found"; o cliente de licença agora é carregado sempre.
2.10.0 - Licença pelo site tools.mlopesdesign.com.br (ML License Hub). O servidor antigo license.mlopesdesign.com.br não é mais consultado. Aceita a chave do Pacote Agência (todos os plugins ML em vários sites). Teste grátis de 30 dias por site; quem já usava o plugin recebe o teste automaticamente na primeira visita ao painel. Sem teste ou licença: só as configurações ficam bloqueadas para alterar; a conversão para WebP no upload (WordPress e ML Gallery Pro), as imagens otimizadas no site e o redirecionamento de uploads antigos continuam funcionando, e nada é apagado. Aba Licença refeita, sem campos de servidor, Product ID e fingerprint.

2.9.60.0 - Atualizações automáticas passam a vir do repositório público de releases (ml-media-master-releases); o código-fonte passa a ser privado. Ícones do plugin na tela de atualizações. Nenhuma outra mudança de comportamento.

2.9.59.0 - Correção definitiva do atualizador automático GitHub/WordPress: adicionado Update URI oficial; integração nativa update_plugins_github.com; cache migrado para site transient com revalidação ETag/Last-Modified; o botão Verificar novamente agora invalida imediatamente o cache próprio; transient update_plugins já armazenado também é reparado; seleção do pacote exige o asset ZIP versionado exato da release e nunca aceita ZIP arbitrário ou source archive; respostas de update/no_update incluem metadados de compatibilidade; limpeza pós-update cobre atualização individual e em lote; removido o renomeador pós-instalação frágil. Slug, pasta raiz, arquivo principal, configurações, licença, conversão WordPress e integração ML Gallery Pro preservados.

2.9.57.0 - Limpeza estrutural pós-auditoria: removidas todas as telas, abas e botões mortos (Lote, Auditoria, Quarentena & Resíduos, Relatórios, painéis de auditoria/lote do ML Gallery Pro) que dependiam de AJAX inexistente; removidos ~140 métodos órfãos de batch/recount/quarentena/relink/sync/NGG; removido cli-batch.php e bootstrap CLI; removido o sweep de banco sync_upload_references no upload (custo alto, ganho zero); JS reescrito mínimo (abas + toasts, zero chamadas AJAX); settings fantasmas (batch_size, ajax_chunk_size, ajax_time_budget) removidas; uninstall.php corrigido (delete_transient real + limpeza de options legadas); display name unificado como ML Media Master; reincluído o auto-updater GitHub (includes/class-mlmm-updater.php) usando asset ZIP da Release, nunca o zipball. Preservados intactos: conversão automática JPG/JPEG/PNG→WebP no upload WordPress, conversão automática ML Gallery Pro via mlgp_after_items_stored (accepted_args=2, paths reais, sem attachment ID), GIF nunca convertido, licenciamento Free/Full e sistema de toasts.

2.9.51.0 - Auditoria identificou bug grave de URL canônica no relink: o motor anterior usava `content_url()` para reconstruir URLs WebP, o que em sites com CDN/cache/multisite pode produzir URLs que não correspondem ao caminho físico realmente servido pelo WordPress. Adicionados helpers `build_canonical_webp_url()` (usa `home_url()` + caminho relativo a WP_CONTENT_DIR com cada segmento rawurlencoded) e `build_canonical_relative_path()` (garante que campos *_path nunca contenham URL completa, apenas wp-content/...). Motor de relink agora reconstrói path e url estritamente a partir da realidade do disco, sem confiar em valores antigos do banco. Corrige caso visível no front: WebP existe fisicamente, mas thumbs renderizam com 404 porque `thumb_url` apontava para .jpg apagado.

Versão 2.9.37.0: adiciona reparo de links WebP existentes para itens ML Gallery Pro já convertidos.

2.9.36.0 - Corrige relink do ML Gallery Pro após conversão: URLs são reconstruídas a partir do caminho físico WebP, file_name passa para .webp e o sync pós-upload localiza a linha também por file_name quando necessário.
2.9.35.0 - Troca o seletor de extensões da quarentena física ML Gallery por checkboxes persistentes com opção Todos, evitando fechamento do dropdown e seleção insegura.
2.9.34.0 - Auditoria ML Gallery Pro refeita em ciclos AJAX com cursor persistido, sem conversão/relink/exclusão, resposta JSON blindada e sem varredura pesada em uma única chamada.
2.9.31.0 - Refeito motor de lote ML Gallery Pro para processar por registros do banco com cursor estável, update dinâmico, erro isolado por item, criação segura de destino WebP, relink e exclusão do original apenas após WebP válido.
2.9.29.0 - Corrigido motor de otimização ML Gallery Pro com resolução robusta de paths relativos/absolutos/URLs, lote máximo aumentado para 1000 e preservação do valor gravado no banco ao relinkar para WebP.
2.9.29.0 - Adicionada auditoria física da pasta wp-content/ml-gallery por extensão, identificação de órfãos não linkados no banco do ML Gallery Pro e quarentena segura por extensão selecionada. Mantidos upload WordPress + ML Gallery Pro convertendo JPG/JPEG/PNG para WebP e preservando GIF/WebP.

2.9.26.0 - Build especial upload/MLGP: força delete_original ativo para JPG/JPEG/PNG após WebP válido; corrige início do processamento ML Gallery Pro removendo auditoria pesada do start/poll/chunk; adiciona botão Processar até zerar; MLGP religa banco para WebP antes de apagar originais JPG/PNG. GIF e WebP preservados.

2.9.20.8 - Correção de motor apenas sobre a base ativa 2.9.20.6: impede uso de endpoint dinâmico nextgen-image/... como destino final de thumb/preview/capa no repair NGG, preservando visual, CSS, JS e identidade admin.

2.9.20.6 - Auditoria NGG agora é paginada em chunks de 500 itens via 3 AJAX actions (mlmm_ngg_audit_start / mlmm_ngg_audit_step / mlmm_ngg_audit_done). Resolve timeout/falha em sites com 600k+ itens NGG. O painel mostra progresso % durante a auditoria. Nenhuma lógica de reparação alterada.

2.9.20.5 - Bump de versão. Consistência interna: plugin header, constante VERSION e readme alinhados.

2.9.20.3 - Reparo de links NGG agora é content-first: a varredura de wp_posts.post_content, wp_postmeta.meta_value e wp_options.option_value executa mesmo quando a tabela wp_ngg_pictures está vazia, truncada ou sem a referência correspondente. Removido o gate em rewrite_gallery_references_in_database() que impedia o sweep quando o plano seed estava vazio. Todo URL /wp-content/gallery/*.(jpg|jpeg|png|webp) é revalidado em disco no momento da reescrita: se o WebP existe e é válido, relink para WebP; se o WebP está ausente mas o original existe, rollback para o original; se nenhum dos dois existe, o URL é classificado como não resolvido e nunca é alterado. Lista de candidatos de rollback expandida para incluir .Jpg, .Jpeg, .Png além de .jpg/.jpeg/.png/.JPG/.JPEG/.PNG (sistemas de arquivo case-sensitive). Relatório passou a distinguir reparos content-first de reparos catalog-seeded (linha NGG presente no banco), e agora reporta também "não resolvidos por conteúdo" separadamente de "não resolvidos por catálogo". Originais nunca são apagados. Thumbs nunca têm dimensão alterada. GIF nunca é convertido. ML Gallery Pro, shortcodes, render, lightbox, slideshow e imagebrowser preservados.

2.9.20.2 - Reparo urgente de links quebrados do NextGEN / Imagely causados por otimização prévia: novo motor de auditoria classifica cada item NGG (original e variantes de thumb, incluindo o padrão thumbs/thumbs_<arquivo>) em saudável, quebrado relinkável para .webp, quebrado com fallback para original, ou sem arquivo físico. A correção agora reescreve as referências reais em wp_posts.post_content, wp_postmeta.meta_value e wp_options.option_value com validação física em disco a cada substituição. WebP só é aplicado quando existe e é válido; se o .webp estiver ausente, a referência volta com segurança para o original .jpg/.jpeg/.png. Originais nunca são apagados durante o reparo. GIF nunca é convertido. Thumbs nunca têm dimensão alterada. Dimensões/shortcodes/lightbox/slideshow/imagebrowser do ML Gallery Pro preservados. Mapa de relink do frontend sincronizado. Relatório expandido com contadores: itens auditados, links quebrados, reparados para WebP, reparados para original, sem arquivo físico, não resolvidos, posts/postmeta/options atualizados. is_gallery_thumb_path agora reconhece thumbs/, thumb/, thumbs_ e thumb_ além do padrão thumbs-. Dry-run real pelo botão Auditar links NGG.

2.9.20.1 - Layout visual alinhado ao padrão oficial ML Lopes Design: logo oficial no cabeçalho, paleta azul petróleo/branco aplicada ao admin, tabs/botões/cards/toasts no padrão visual da base mestre. Nenhuma alteração de motor funcional.

2.9.19.9 - Hardening técnico: url_to_abspath agora valida caminhos somente dentro de uploads/gallery; auto-run AJAX ganhou expiração segura no localStorage com retomada manual; uninstall limpa estados do ML Gallery Pro; CLI aceita caminho dinâmico para wp-load.php; get_effective_batch_size ficou mais robusto em inicialização precoce.

2.9.19.7 - ML Gallery Pro: novo workflow por gallery — seletor de gallery, auditoria e otimização por gallery individual, relatório persistente por job com início/fim/batch/convertidos/religados/GIF ignorados/ausentes/erros. Originais nunca apagados — explicitamente confirmado no relatório. Pause/Resume/Stop funcionam por gallery. Tabela de galleries suportada com fallback para agrupamento por gallery_id.
2.9.19.6 - ML Gallery Pro: adicionado card de métricas "Convertidos / Religados" (variantes WebP prontas e religadas). Prioridade de batch size corrigida: usa ajax_chunk_size salvo no plugin como padrão; fallback 25 apenas se não configurado. Seletor no painel inicializado com o valor configurado.
2.9.19.5 - ML Gallery Pro: implementado estado de job persistente no servidor (cursor, status, contadores salvos em WP option). Pause/Stop/Resume agora controlam flag real no backend; o loop cliente verifica o status do servidor em cada chunk. Status sobrevive ao refresh de página. Painel bootstrapped com estado real ao carregar. Licença: campo de mensagem de erro removido do layout; erros surfacem exclusivamente via toast. Versão corretiva funcional.
2.9.19.4 - Removidas todas as saídas de admin notice do WordPress (notice notice-success, notice notice-error, notice notice-warning). Todo feedback do plugin é entregue exclusivamente via sistema de toast. Nenhuma mensagem de erro ou sucesso aparece no header ou layout central do admin.
2.9.19.2 - Removido o popup de confirmação da otimização do ML Gallery Pro. A ação agora inicia diretamente com toast informativo, mantendo GIF preservado e thumbs com tamanho intacto.
2.9.19.0 - Aba Auditoria separada em duas seções dedicadas: "Auditoria" (links de conteúdo + NGG) e "Quarentena & Resíduos" (quarentena de originais + resíduos físicos + registro operacional). ML Gallery Pro permanece em aba própria. Adicionada verificação de dimensões em tempo de execução no módulo ML Gallery Pro: WebP gerado com dimensões divergentes é descartado automaticamente, garantindo que thumbs nunca tenham tamanho alterado. Nenhum GIF convertido. Slug, pasta raiz e arquivo principal preservados.
2.9.18.0 - Adicionada compatibilidade dedicada com ML Gallery Pro para auditoria e otimização segura de itens locais, com nova aba própria no painel. GIF permanece intocado, thumbs mantêm exatamente o tamanho atual e o relink de file_url/thumb_url/medium_url/large_url só ocorre quando o WebP correspondente existe fisicamente.


= 2.9.20.0 =
* Added runtime detection for NextGEN / Imagely and ML Gallery Pro to enable features only when each integration is present.
