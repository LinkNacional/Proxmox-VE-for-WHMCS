<?php

/*
	Proxmox VE for WHMCS - Addon/Server Modules for WHMCS (& PVE)
	https://github.com/The-Network-Crew/Proxmox-VE-for-WHMCS/
	File: /modules/servers/pvewhmcs/novnc_router.php (VNC)

	Authenticated console launcher. The browser never supplies the PVE host,
	port or ticket: they are derived from the WHMCS service and the PVE API
	after the client session and the service ownership are checked.
*/

require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../modules/addons/pvewhmcs/proxmox.php';
require_once __DIR__ . '/../../../modules/addons/pvewhmcs/settings.php';

use Illuminate\Database\Capsule\Manager as Capsule;

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

function pvewhmcs_router_deny($code, $msg) {
	http_response_code($code);
	header('Content-Type: text/plain; charset=utf-8');
	echo $msg;
	exit;
}

if (empty($_SESSION['uid'])) {
	pvewhmcs_router_deny(403, 'Forbidden: client session required.');
}

$uid = (int) $_SESSION['uid'];
$serviceid = isset($_GET['serviceid']) ? (int) $_GET['serviceid'] : 0;
if ($serviceid <= 0) {
	pvewhmcs_router_deny(400, 'Missing serviceid.');
}

$service = Capsule::table('tblhosting')->where('id', $serviceid)->where('userid', $uid)->first();
if (!$service) {
	pvewhmcs_router_deny(403, 'Forbidden: service does not belong to this client.');
}
if (!in_array($service->domainstatus, array('Active', 'Suspended'), true)) {
	pvewhmcs_router_deny(403, 'Forbidden: service is not active.');
}

$guest = Capsule::table('mod_pvewhmcs_vms')->where('id', $serviceid)->first();
if (!$guest) {
	pvewhmcs_router_deny(404, 'No Proxmox guest linked to this service.');
}

$server = Capsule::table('tblservers')->where('id', $service->server)->first();
if (!$server) {
	pvewhmcs_router_deny(500, 'Server configuration missing.');
}

$port = !empty($server->port) ? (int) $server->port : 8006;

// Node lookup needs a user with VM.Audit: the server account, not the VNC one.
try {
	$api = new PVE2_API($server->hostname, $server->username, 'pam', decrypt($server->password), $port, pvewhmcs_verify_ssl());
} catch (\Throwable $e) {
	pvewhmcs_router_deny(500, 'Unable to initialise the PVE client.');
}
if (!$api->login()) {
	pvewhmcs_router_deny(502, 'Unable to authenticate against Proxmox VE.');
}

$node = null;
foreach ((array) $api->get('/cluster/resources?type=vm') as $res) {
	if ((int) ($res['vmid'] ?? 0) === (int) $guest->vmid) {
		$node = $res['node'] ?? null;
		break;
	}
}
if (!$node) {
	pvewhmcs_router_deny(404, 'Guest not found on the cluster.');
}

$vnc_secret = pvewhmcs_vnc_secret();
if ($vnc_secret === '') {
	pvewhmcs_router_deny(500, 'VNC secret is not configured.');
}

try {
	$vnc = new PVE2_API($server->hostname, 'vnc', 'pve', $vnc_secret, $port, pvewhmcs_verify_ssl());
} catch (\Throwable $e) {
	pvewhmcs_router_deny(500, 'Unable to initialise the VNC client.');
}
if (!$vnc->login()) {
	pvewhmcs_router_deny(502, 'Unable to authenticate the VNC user.');
}

$vtype = ($guest->vtype === 'lxc') ? 'lxc' : 'qemu';
$vmproxy = $vnc->post('/nodes/' . $node . '/' . $vtype . '/' . $guest->vmid . '/vncproxy', array('websocket' => '1'));
if (empty($vmproxy['ticket'])) {
	pvewhmcs_router_deny(502, 'Proxmox did not return a console ticket.');
}

$vncticket = $vmproxy['ticket'];
$path = 'api2/json/nodes/' . $node . '/' . $vtype . '/' . $guest->vmid . '/vncwebsocket?port=' . (int) $vmproxy['port'] . '&vncticket=' . urlencode($vncticket);

$url = './novnc/vnc.html?autoconnect=true&encrypt=true'
	. '&host=' . rawurlencode($server->hostname)
	. '&port=' . $port
	. '&password=' . urlencode($vncticket)
	. '&path=' . urlencode($path);

header('Location: ' . $url, true, 302);
exit;
