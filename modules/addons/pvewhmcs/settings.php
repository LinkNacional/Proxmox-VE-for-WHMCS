<?php

/*
	Proxmox VE for WHMCS - Addon/Server Modules for WHMCS (& PVE)
	https://github.com/The-Network-Crew/Proxmox-VE-for-WHMCS/
	File: /modules/addons/pvewhmcs/settings.php (Addon settings helpers)

	Copyright (C) The Network Crew Pty Ltd (TNC) & Co.

    This program is free software: you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation, either version 3 of the License, or
    (at your option) any later version.
*/

// SETTING: Verify TLS certificate on PVE API requests.
// Defaults to false when the column or the addon table is missing, so an
// installation that has not run the upgrade keeps its previous behaviour.
if (!function_exists('pvewhmcs_verify_ssl')) {
	function pvewhmcs_verify_ssl() {
		try {
			if (!class_exists('\Illuminate\Database\Capsule\Manager')) {
				return false;
			}
			return (bool) \Illuminate\Database\Capsule\Manager::table('mod_pvewhmcs')
				->where('id', '1')
				->value('verify_ssl');
		} catch (\Exception $e) {
			return false;
		}
	}
}


// SETTING: Proxmox firewall security group applied to provisioned guests.
// Empty means "do not attach a security group".
if (!function_exists('pvewhmcs_firewall_group')) {
	function pvewhmcs_firewall_group() {
		try {
			if (!class_exists('\Illuminate\Database\Capsule\Manager')) {
				return '';
			}
			$group = \Illuminate\Database\Capsule\Manager::table('mod_pvewhmcs')
				->where('id', '1')
				->value('firewall_group');
			return trim((string) $group);
		} catch (\Exception $e) {
			return '';
		}
	}
}


// SETTING: VNC password for the restricted pve user, decrypted for use.
// Legacy rows are still plain text; decrypt() returns '' for those.
if (!function_exists('pvewhmcs_vnc_secret')) {
	function pvewhmcs_vnc_secret() {
		try {
			if (!class_exists('\Illuminate\Database\Capsule\Manager')) {
				return '';
			}
			$raw = trim((string) \Illuminate\Database\Capsule\Manager::table('mod_pvewhmcs')
				->where('id', '1')
				->value('vnc_secret'));
			if ($raw === '') {
				return '';
			}
			$plain = decrypt($raw);
			return ($plain !== '' && $plain !== false) ? $plain : $raw;
		} catch (\Exception $e) {
			return '';
		}
	}
}


// SETTING: expose the client console (noVNC). Off by default: the browser
// cannot reach PVE:8006 in the supported topology, so the console stays
// disabled until the WebSocket proxy (1.3.8) is in place.
if (!function_exists('pvewhmcs_console_enabled')) {
	function pvewhmcs_console_enabled() {
		try {
			if (!class_exists('\Illuminate\Database\Capsule\Manager')) {
				return false;
			}
			return (bool) \Illuminate\Database\Capsule\Manager::table('mod_pvewhmcs')
				->where('id', '1')
				->value('console_enabled');
		} catch (\Exception $e) {
			return false;
		}
	}
}

?>
