<?php
/**
 * Registra el tab oculto del controlador admin
 * Necesario para que PS gestione los permisos y la URL del controlador
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class InstallModuleTab extends Module
{
}

// Este archivo es solo informativo, la instalación del tab
// se hace directamente en el install() del módulo principal
// mediante la propiedad $this->tabs
