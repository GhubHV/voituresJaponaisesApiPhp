<?php

defined('DS') or define('DS', DIRECTORY_SEPARATOR);
defined('APP_ROOT') or define('APP_ROOT', '..' . DS);
defined('INCLUDE_PATH') or define('INCLUDE_PATH', APP_ROOT . 'includes' . DS);
defined('CORE_PATH') or define('CORE_PATH', APP_ROOT . 'core' . DS);

require_once(INCLUDE_PATH . 'config.php');
require_once(INCLUDE_PATH . 'mail/mailTool.php');

require_once(CORE_PATH . 'user.php');
require_once(CORE_PATH . 'vehicule.php');
require_once(CORE_PATH . 'marque.php');
require_once(CORE_PATH . 'modele.php');
require_once(CORE_PATH . 'privileges.php');
require_once(CORE_PATH . 'privilegesRef.php');