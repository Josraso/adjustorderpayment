{* AdjustOrderPayment - Botón de ajuste de pago *}
<div id="aop-adjust-wrap" class="alert alert-warning" style="border-left: 4px solid #e08e0b; padding: 12px 16px; margin-bottom: 15px;">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
        <div>
            <strong>⚠ Discrepancia de pago detectada</strong><br>
            <small>
                Pago registrado: <strong>{$aop_total_paid|string_format:"%.2f"} {$aop_currency}</strong>
                &nbsp;→&nbsp;
                Total del pedido: <strong>{$aop_total_order|string_format:"%.2f"} {$aop_currency}</strong>
                &nbsp;
                {if $aop_difference > 0}
                    <span style="color:#27ae60;">(+{$aop_difference|string_format:"%.2f"} {$aop_currency})</span>
                {else}
                    <span style="color:#e74c3c;">({$aop_difference|string_format:"%.2f"} {$aop_currency})</span>
                {/if}
            </small>
        </div>
        <button id="aop-adjust-btn" class="btn btn-warning btn-sm" style="white-space:nowrap;">
            <i class="material-icons" style="vertical-align:middle;font-size:16px;">sync</i>
            &nbsp;Ajustar pago a {$aop_total_order|string_format:"%.2f"} {$aop_currency}
        </button>
    </div>
</div>

<script>
(function() {
    var btn     = document.getElementById('aop-adjust-btn');
    if (!btn) return;

    var ajaxUrl  = '{$aop_ajax_url nofilter}';
    var idOrder  = {$aop_id_order|intval};
    var amtOrder = '{$aop_total_order|string_format:"%.2f"}';
    var currency = '{$aop_currency}';

    btn.addEventListener('click', function() {
        if (!confirm('¿Ajustar el pago registrado a ' + amtOrder + ' ' + currency + '?\n\nEsta acción quedará registrada en el log.')) {
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="material-icons" style="vertical-align:middle;font-size:16px;">hourglass_empty</i> Ajustando...';

        var formData = new FormData();
        formData.append('id_order', idOrder);

        fetch(ajaxUrl, {method: 'POST', body: formData})
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                var wrap = document.getElementById('aop-adjust-wrap');
                wrap.className = 'alert alert-success';
                wrap.style.borderLeft = '4px solid #27ae60';
                wrap.innerHTML = '<strong>✓ Pago ajustado. Recargando...</strong>';
                setTimeout(function() { window.location.reload(); }, 1500);
            } else {
                alert('Error: ' + data.message);
                btn.disabled = false;
                btn.innerHTML = '<i class="material-icons" style="vertical-align:middle;font-size:16px;">sync</i> Ajustar pago';
            }
        })
        .catch(function(e) {
            alert('Error de conexión: ' + e.message);
            btn.disabled = false;
            btn.innerHTML = '<i class="material-icons" style="vertical-align:middle;font-size:16px;">sync</i> Ajustar pago';
        });
    });
})();
</script>
