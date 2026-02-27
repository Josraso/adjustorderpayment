<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class AdminAdjustOrderPaymentController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap  = true;
        $this->table      = 'adjustorderpayment_log';
        $this->identifier = 'id_log';
        $this->lang       = false;
        $this->noLink     = true;

        parent::__construct();

        $this->page_header_toolbar_title = $this->l('Log de ajustes de pago');

        $this->fields_list = [
            'id_log' => [
                'title' => $this->l('ID'),
                'width' => 40,
            ],
            'id_order' => [
                'title'      => $this->l('Pedido'),
                'width'      => 60,
                'havingFilter' => true,
            ],
            'employee_name' => [
                'title'      => $this->l('Empleado'),
                'filter_key' => 'e!name',
            ],
            'amount_before' => [
                'title'      => $this->l('Importe antes'),
                'type'       => 'price',
                'currency'   => true,
            ],
            'amount_after' => [
                'title'      => $this->l('Importe después'),
                'type'       => 'price',
                'currency'   => true,
            ],
            'date_add' => [
                'title' => $this->l('Fecha'),
                'type'  => 'datetime',
            ],
        ];
    }

    public function getList($idLang, $orderBy = null, $orderWay = null, $start = 0, $limit = null, $idLangShop = false)
    {
        $this->_select = 'CONCAT(e.firstname, " ", e.lastname) AS employee_name';
        $this->_join   = 'LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON e.id_employee = a.id_employee';
        parent::getList($idLang, $orderBy, $orderWay, $start, $limit, $idLangShop);
    }

    public function postProcess()
    {
        if (Tools::getValue('action') === 'adjust' && Tools::getValue('ajax')) {
            $this->ajaxProcessAdjust();
        }
        parent::postProcess();
    }

    protected function ajaxProcessAdjust()
    {
        header('Content-Type: application/json; charset=utf-8');

        $idOrder = (int)Tools::getValue('id_order');

        if (!$idOrder) {
            die(json_encode(['success' => false, 'message' => 'ID de pedido inválido']));
        }

        $result = $this->module->ajaxAdjust($idOrder, (int)$this->context->employee->id);

        die(json_encode($result));
    }

    // No permitir borrado desde el listado
    public function initToolbar()
    {
        parent::initToolbar();
        unset($this->toolbar_btn['new']);
    }
}
