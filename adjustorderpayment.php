<?php
/**
 * AdjustOrderPayment
 * Ajusta el pago registrado al total real del pedido con un solo clic.
 *
 * @author    Jose / Claude
 * @license   MIT
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class AdjustOrderPayment extends Module
{
    public $tabs = [
        [
            'name'              => 'Log Ajustes Pago',
            'class_name'        => 'AdminAdjustOrderPayment',
            'visible'           => true,
            'parent_class_name' => 'AdminParentOrders',
        ],
    ];

    public function __construct()
    {
        $this->name          = 'adjustorderpayment';
        $this->tab           = 'administration';
        $this->version       = '1.0.0';
        $this->author        = 'Jose';
        $this->need_instance = 0;
        $this->bootstrap     = true;

        parent::__construct();

        $this->displayName = $this->l('Adjust Order Payment');
        $this->description = $this->l('Detecta discrepancias entre el pago registrado y el total del pedido y permite ajustarlas con un clic.');
        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => _PS_VERSION_];
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('displayAdminOrderTop')
            && $this->createLogTable();
    }

    public function uninstall()
    {
        return parent::uninstall();
        // Mantenemos la tabla de log por si se reinstala
    }

    private function createLogTable()
    {
        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'adjustorderpayment_log` (
            `id_log`        INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_order`      INT(11) UNSIGNED NOT NULL,
            `id_employee`   INT(11) UNSIGNED NOT NULL,
            `amount_before` DECIMAL(20,6) NOT NULL DEFAULT 0,
            `amount_after`  DECIMAL(20,6) NOT NULL DEFAULT 0,
            `date_add`      DATETIME NOT NULL,
            PRIMARY KEY (`id_log`),
            KEY `id_order` (`id_order`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

        return Db::getInstance()->execute($sql);
    }

    /**
     * Hook para PS 1.7 / PS 8 / PS 9
     */
    public function hookDisplayAdminOrderTop($params)
    {
        return $this->renderWidget($params);
    }

    private function renderWidget($params)
    {
        $idOrder = isset($params['id_order']) ? (int)$params['id_order'] : 0;

        if (!$idOrder) {
            return '';
        }

        $order = new Order($idOrder);
        if (!Validate::isLoadedObject($order)) {
            return '';
        }

        // Obtener suma de pagos registrados
        $totalPaid = $this->getOrderPaymentTotal($order->reference);

        // Total real del pedido
        $totalOrder = (float)$order->total_paid_tax_incl;

        // Sin discrepancia → no mostramos nada
        if (abs($totalPaid - $totalOrder) < 0.01) {
            return '';
        }

        $currency = new Currency($order->id_currency);

        $this->context->smarty->assign([
            'aop_id_order'     => $idOrder,
            'aop_total_paid'   => $totalPaid,
            'aop_total_order'  => $totalOrder,
            'aop_difference'   => round($totalOrder - $totalPaid, 2),
            'aop_currency'     => $currency->sign,
            'aop_ajax_url'     => $this->getAjaxUrl(),
            'aop_token'        => Tools::getAdminTokenLite('AdminOrders'),
        ]);

        return $this->display(__FILE__, 'views/templates/hook/adjust_button.tpl');
    }

    private function getOrderPaymentTotal($reference)
    {
        $result = Db::getInstance()->getValue(
            'SELECT SUM(amount) FROM `' . _DB_PREFIX_ . 'order_payment`
             WHERE `order_reference` = \'' . pSQL($reference) . '\''
        );
        return (float)$result;
    }

    private function getAjaxUrl()
    {
        return Context::getContext()->link->getAdminLink('AdminAdjustOrderPayment', true, [], ['ajax' => 1, 'action' => 'adjust']);
    }

    /**
     * Método público para llamadas AJAX desde el controlador
     */
    public function ajaxAdjust($idOrder, $idEmployee)
    {
        $order = new Order((int)$idOrder);

        if (!Validate::isLoadedObject($order)) {
            return ['success' => false, 'message' => 'Pedido no encontrado'];
        }

        $totalOrder    = (float)$order->total_paid_tax_incl;
        $totalPaidNow  = $this->getOrderPaymentTotal($order->reference);

        if (abs($totalPaidNow - $totalOrder) < 0.01) {
            return ['success' => false, 'message' => 'No hay discrepancia que ajustar'];
        }

        // Actualizar el pago
        $updated = Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'order_payment`
             SET `amount` = ' . (float)$totalOrder . '
             WHERE `order_reference` = \'' . pSQL($order->reference) . '\''
        );

        if (!$updated) {
            return ['success' => false, 'message' => 'Error al actualizar el pago'];
        }

        // Guardar log
        Db::getInstance()->insert('adjustorderpayment_log', [
            'id_order'      => (int)$idOrder,
            'id_employee'   => (int)$idEmployee,
            'amount_before' => (float)$totalPaidNow,
            'amount_after'  => (float)$totalOrder,
            'date_add'      => date('Y-m-d H:i:s'),
        ]);

        return [
            'success'        => true,
            'message'        => 'Pago ajustado correctamente',
            'amount_before'  => $totalPaidNow,
            'amount_after'   => $totalOrder,
        ];
    }
}
