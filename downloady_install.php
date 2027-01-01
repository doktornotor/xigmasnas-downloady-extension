#!/usr/local/bin/php-cgi -f
<?php
require_once 'config.inc';
require_once 'util.inc';

$install_dir = dirname(__FILE__);                           // get directory where the installer script resides
if (!is_dir("{$install_dir}/downloady")) { mkdir("{$install_dir}/downloady", 0775, true); }

$return_val = mwexec("fetch -vo {$install_dir}/downloady/downloady-install.php 'https://raw.githubusercontent.com/doktornotor/xigmasnas-downloady-extension/refs/heads/master/downloady_install.php'", true);
if ($return_val == 0) { 
    chmod("{$install_dir}/downloady/downloady-install.php", 0775);
    require_once("{$install_dir}/downloady/downloady-install.php"); 
}
else { echo "\nInstallation file 'downloady-install.php' not found, installation aborted!\n"; }
?>
