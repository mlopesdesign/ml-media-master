/**
 * ML Media Master — painel: abas, avisos e conversão em lote.
 */
(function ($) {
  'use strict';

  function showToast(message, type, timeout) {
    var $area = $('#mlmm-toast-area');
    if (!$area.length || !message) {
      return;
    }

    var cls = 'mlmm-toast mlmm-toast-' + (type === 'error' ? 'error' : (type === 'warning' ? 'warning' : 'success'));
    var $toast = $('<div/>', { 'class': cls, text: message, role: 'status' });

    $area.append($toast);
    window.requestAnimationFrame(function () {
      $toast.addClass('is-visible');
    });

    window.setTimeout(function () {
      $toast.fadeOut(250, function () {
        $toast.remove();
      });
    }, Math.max(2000, parseInt(timeout || 5000, 10)));
  }

  /* Conversão em lote: enquanto a tela está aberta, pede uma rodada curta atrás da outra. */
  function lote() {
    var $box = $('#mlmm-lote');
    if (!$box.length) {
      return;
    }
    var cfg = (window.MLMM_ADMIN && window.MLMM_ADMIN.strings) || {};
    var estado = $box.data('estado');
    var pedindo = false;
    var erros = 0;
    var numero = new Intl.NumberFormat('pt-BR');

    function campo(nome) {
      return $box.find('[data-lote="' + nome + '"]');
    }

    function fotos(n) {
      return numero.format(n) + (n === 1 ? ' foto' : ' fotos');
    }

    function mensagem() {
      if (estado.status === 'rodando') {
        return estado.ocupado ? 'A fila em segundo plano está convertendo agora. Aguarde um instante…' : 'Convertendo… ' + (estado.faltam === 1 ? 'falta ' : 'faltam ') + fotos(estado.faltam) + '.';
      }
      if (estado.motivo) {
        return 'Pausado: ' + estado.motivo;
      }
      if (estado.status === 'pausado') {
        return estado.faltam ? 'Pausado. ' + (estado.faltam === 1 ? 'Falta ' : 'Faltam ') + fotos(estado.faltam) + '.' : 'Pausado. Não falta nenhuma foto.';
      }
      if (estado.bloqueio) {
        return estado.bloqueio;
      }
      if (estado.faltam) {
        return fotos(estado.faltam) + (estado.faltam === 1 ? ' pronta para converter.' : ' prontas para converter.');
      }
      if (estado.falhas) {
        return 'Não falta nenhuma foto que dê para converter. Veja abaixo as que ficaram de fora.';
      }
      return 'Tudo certo: não há foto JPG nem PNG para converter.';
    }

    function desenhar() {
      var rodando = estado.status === 'rodando';
      var pausado = estado.status === 'pausado';
      campo('faltam').text(numero.format(estado.faltam));
      campo('feitas').text(numero.format(estado.feitas));
      campo('falhas').text(numero.format(estado.falhas));
      campo('original').text(estado.apagar ? 'Será apagada' : 'Fica guardada');
      campo('mensagem').text(mensagem());
      $box.toggleClass('is-running', rodando);
      $box.find('.mlmm-progress').attr('aria-valuenow', estado.pct).children().css('width', estado.pct + '%');

      var pode = !estado.bloqueio;
      $box.find('[data-lote-op="iniciar"]').prop('hidden', rodando || pausado || !estado.faltam).prop('disabled', !pode);
      $box.find('[data-lote-op="continuar"]').prop('hidden', !pausado || !estado.faltam).prop('disabled', !pode);
      $box.find('[data-lote-op="pausar"]').prop('hidden', !rodando).prop('disabled', false);
      $box.find('[data-lote-op="refazer"]').prop('hidden', rodando || !estado.falhas).prop('disabled', !pode);
      campo('aviso').prop('hidden', !estado.apagar || rodando || (pausado && estado.confirmado) || !(estado.faltam || estado.falhas));

      var $corpo = campo('lista').prop('hidden', !estado.lista.length).find('tbody').empty();
      $.each(estado.lista, function (i, item) {
        var $nome = item.link ? $('<a/>', { href: item.link, text: item.nome }) : $('<span/>', { text: item.nome });
        $corpo.append($('<tr/>').append($('<td/>').append($nome), $('<td/>', { text: item.motivo })));
      });
    }

    function pedir(op, extra) {
      pedindo = true;
      return $.post(cfg.ajax, $.extend({ action: 'mlmm_lote', nonce: cfg.nonce, op: op }, extra || {}))
        .then(function (r, texto, x) {
          // Resposta que não é a do plugin (ex.: página de erro) conta como erro, nunca como sucesso.
          if (!r || !r.success) {
            return $.Deferred().reject(x);
          }
          erros = 0;
          estado = r.data;
          desenhar();
          return r;
        })
        .always(function () {
          pedindo = false;
        });
    }

    function andar() {
      if (estado.status !== 'rodando' || pedindo) {
        return;
      }
      pedir('passo').fail(function (x) {
        erros += 1;
        if (x.status === 403 || erros >= 5) {
          campo('mensagem').text((x.responseJSON && x.responseJSON.data && x.responseJSON.data.mensagem) || 'Sem resposta do servidor. A conversão continua em segundo plano; recarregue a página para acompanhar.');
          erros = 99;
        }
      }).always(function () {
        if (estado.status === 'rodando' && erros < 5) {
          window.setTimeout(andar, erros ? 5000 : (estado.ocupado ? 3000 : 200));
        }
      });
    }

    $box.on('click', '[data-lote-op]', function () {
      var $botao = $(this);
      var op = $botao.data('lote-op');
      $botao.prop('disabled', true);
      erros = 0;
      // Pausar não espera a rodada em andamento terminar.
      pedir(op, { confirmo: $('#mlmm-lote-confirmo').is(':checked') ? '1' : '0' })
        .done(function () {
          $('#mlmm-lote-confirmo').prop('checked', false);
          andar();
        })
        .fail(function (x) {
          var dados = (x.responseJSON && x.responseJSON.data) || {};
          showToast(dados.mensagem || 'Não deu certo. Tente de novo.', 'error', 8000);
          desenhar();
          if (dados.confirmar) {
            campo('aviso').prop('hidden', false);
            $('#mlmm-lote-confirmo').trigger('focus');
          }
        });
    });

    desenhar();
    andar();
  }

  $(function () {
    // Tab navigation.
    $('.mlmm-tab-button').on('click', function () {
      var target = $(this).data('tab');
      if (!target || $(this).is(':disabled')) {
        return;
      }
      $('.mlmm-tab-button').removeClass('is-active').attr('aria-selected', 'false');
      $('.mlmm-tab-panel').removeClass('is-active');
      $('.mlmm-tab-button[data-tab="' + target + '"]').addClass('is-active').attr('aria-selected', 'true');
      $('.mlmm-tab-panel[data-tab-panel="' + target + '"]').addClass('is-active');
    });

    // Links internos para uma aba (ex.: aviso "Ativar licença") e #mlmm-tab-<aba> na URL.
    $(document).on('click', '.mlmm-tab-link', function (e) {
      var target = $(this).data('tab');
      if (target) {
        e.preventDefault();
        $('.mlmm-tab-button[data-tab="' + target + '"]').trigger('click');
      }
    });
    var hashTab = (window.location.hash || '').match(/^#mlmm-tab-([a-z0-9_-]+)$/i);
    if (hashTab) {
      $('.mlmm-tab-button[data-tab="' + hashTab[1] + '"]').trigger('click');
    }

    lote();

    // Deferred toast (settings saved, license actions).
    var $deferred = $('#mlmm-deferred-toast');
    if ($deferred.length) {
      showToast(
        $deferred.data('message') || (window.MLMM_ADMIN && MLMM_ADMIN.strings && MLMM_ADMIN.strings.saved) || 'Configurações salvas.',
        $deferred.data('type') || 'success',
        parseInt($deferred.data('timeout') || 5000, 10)
      );
      $deferred.remove();
    }

    // One-time version news toast after update.
    var $version = $('#mlmm-version-toast');
    if ($version.length) {
      showToast(
        $version.data('message') || (window.MLMM_ADMIN && MLMM_ADMIN.strings && MLMM_ADMIN.strings.whatsNewTitle) || 'Novidades da versão',
        $version.data('type') || 'success',
        parseInt($version.data('timeout') || 10000, 10)
      );
      $version.remove();
    }
  });
})(jQuery);
