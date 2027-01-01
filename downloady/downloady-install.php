<?php
/*
    downloady-install.php

    Copyright (c) 2015 - 2017 Andreas Schmidhuber
    All rights reserved.

    Redistribution and use in source and binary forms, with or without
    modification, are permitted provided that the following conditions are met:

    1. Redistributions of source code must retain the above copyright notice, this
       list of conditions and the following disclaimer.
    2. Redistributions in binary form must reproduce the above copyright notice,
       this list of conditions and the following disclaimer in the documentation
       and/or other materials provided with the distribution.

    THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS" AND
    ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE IMPLIED
    WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE
    DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT OWNER OR CONTRIBUTORS BE LIABLE FOR
    ANY DIRECT, INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES
    (INCLUDING, BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES;
    LOSS OF USE, DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND
    ON ANY THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT
    (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE OF THIS
    SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.

    The views and conclusions contained in the software and documentation are those
    of the authors and should not be interpreted as representing official policies,
    either expressed or implied, of the FreeBSD Project.
*/
// extension version
$v = "v0.2.0";
$appname = "Downloady";
$config_appname = "downloady";

require_once 'config.inc';
require_once 'util.inc';

// install extension
global $input_errors;
global $savemsg;

// get directory where the installer script resides
$install_dir = dirname(__FILE__)."/";
if (!is_dir("{$install_dir}log")) { mkdir("{$install_dir}log", 0775, true); }

// create stripped version name
$vs = str_replace(".", "", $v);
// fetch release archive
$return_val = mwexec("fetch -vo {$install_dir}master.zip 'https://github.com/doktornotor/xigmasnas-downloady-extension/releases/download/{$v}/downloady-{$vs}.zip'", true);
if ($return_val == 0) {
    $return_val = mwexec("tar -xf {$install_dir}master.zip -C {$install_dir} --exclude='.git*' --strip-components 2", true);
    if ($return_val == 0) {
        mwexec("rm -f {$install_dir}master.zip");
        mwexec("chmod -R 755 {$install_dir}x64");    // make wget executable
        if (is_file("{$install_dir}version.txt")) { $file_version = exec("cat {$install_dir}version.txt"); }
        else { $file_version = "n/a"; }
        $savemsg = sprintf(gettext("Update to version %s completed!"), $file_version);
    }
    else {
        $input_errors[] = sprintf(gettext("Archive file %s not found, installation aborted!"), "master.zip corrupt /");
        return;
    }
}
else {
    $input_errors[] = sprintf(gettext("Archive file %s not found, installation aborted!"), "master.zip");
    return;
}

// install / update application on XigmaNAS
if ( !isset($config['downloady']) || !is_array($config['downloady'])) {
    $config['downloady'] = array();     // new installation
    $new_installation = true;
}
$config['downloady']['appname'] = $appname;
$config['downloady']['version'] = exec("cat {$install_dir}version.txt");
$config['downloady']['rootfolder'] = $install_dir;

// remove start/stop commands
// remove existing old rc format entries
if (is_array($config['rc']) && is_array($config['rc']['postinit']) && is_array( $config['rc']['postinit']['cmd'])) {
    $rc_param_count = count($config['rc']['postinit']['cmd']);
    for ($i = 0; $i < $rc_param_count; ++$i) {
        if (preg_match('/downloady/', $config['rc']['postinit']['cmd'][$i])) unset($config['rc']['postinit']['cmd'][$i]);
    }
}
if (is_array($config['rc']) && is_array($config['rc']['shutdown']) && is_array( $config['rc']['shutdown']['cmd'])) {
    $rc_param_count = count($config['rc']['shutdown']['cmd']);
    for ($i = 0; $i < $rc_param_count; ++$i) {
        if (preg_match('/downloady/', $config['rc']['shutdown']['cmd'][$i])) unset($config['rc']['shutdown']['cmd'][$i]);
    }
}
// remove existing entries for new rc format
if (is_array($config['rc']) && is_array($config['rc']['param'])) {
        $rc_param_count = count($config['rc']['param']);
    for ($i = 0; $i < $rc_param_count; $i++) {
        if (preg_match('/downloady/', $config['rc']['param'][$i]['value'])) unset($config['rc']['param'][$i]);
        }
}

// postinit command
$rc_param = [];
$rc_param['uuid'] = uuid();
$rc_param['name'] = "{$appname} Extension";
$rc_param['value'] = "/usr/local/bin/php-cgi -f {$config['downloady']['rootfolder']}downloady-start.php";
$rc_param['comment'] = "Start {$appname} Extension";
$rc_param['typeid'] = '2';
$rc_param['enable'] = true;
$config['rc']['param'][] = $rc_param;
$config['downloady']['rc_uuid_start'] = $rc_param['uuid'];
unset($rc_param);

/* shutdown command */
$rc_param = [];
$rc_param['uuid'] = uuid();
$rc_param['name'] = "{$appname} Extension";
$rc_param['value'] = "/usr/local/bin/php-cgi -f {$config['downloady']['rootfolder']}downloady-stop.php";
$rc_param['comment'] = "Stop {$appname} Extension";
$rc_param['typeid'] = '3';
$rc_param['enable'] = true;
$config['rc']['param'][] = $rc_param;
$config['downloady']['rc_uuid_stop'] = $rc_param['uuid'];

write_config();
require_once("{$config['downloady']['rootfolder']}downloady-start.php");
if ($new_installation) echo "\nInstallation completed, use WebGUI | Extensions | ".$appname." to configure the application!\n";
?>
