<template id="plantillaPagoSolicitud">
    <fieldset class="grupo-pago-solicitud">
        <legend></legend>
        <p data-resumen></p>
        <input type="hidden" data-campo="total">
        <input type="hidden" data-campo="totalAnuarios">
        <div data-anuarios hidden>
            <label>Abono de anuarios (S/)<input data-campo="abono" type="number" min="0" step="0.01" value="0"></label>
            <label data-motivo>Motivo del saldo sin abono<input data-campo="motivo" type="text" maxlength="255"></label>
        </div>
        <p><strong data-pagado></strong></p>
        <div data-confirmacion hidden>
            <label>Medio de pago
                <select data-campo="metodo"><option value="">Elegir medio</option><option value="yape">Yape</option><option value="transferencia">Transferencia bancaria</option></select>
            </label>
            <div data-yape-alexis hidden>
                <img src="img/qr-yape-compra.png" width="125" height="125" alt="QR de Yape de Alexis">
                <p>Yape de Alexis · 953 203 115</p>
            </div>
            <label data-seguridad hidden>Código de seguridad Yape
                <input data-campo="seguridad" inputmode="numeric" pattern="[0-9]{3}" maxlength="3" autocomplete="off">
            </label>
            <label class="confirmar-pago-solicitud"><input data-campo="confirmado" type="checkbox" value="1"> Confirmo que realicé el pago a este proveedor.</label>
        </div>
    </fieldset>
</template>
