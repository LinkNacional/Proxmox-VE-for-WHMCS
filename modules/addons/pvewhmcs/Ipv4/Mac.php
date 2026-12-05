<?php

/*
	Proxmox VE for WHMCS - Addon/Server Modules for WHMCS (& PVE)
	https://github.com/The-Network-Crew/Proxmox-VE-for-WHMCS/
	File: /modules/addons/pvewhmcs/Ipv4/Mac.php (MAC address helper)
*/

// HELPER: normalise and validate a MAC address bound to an IPv4 entry.
// Based on the helper proposed in upstream PR #171.
class Ipv4_Mac
{
	private $mac;
	const ERROR_ADDR_FORMAT = 'MAC address string format error';

	// Accepts aa:bb:cc:dd:ee:ff, aa-bb-cc-dd-ee-ff, aabb.ccdd.eeff, aabbccddeeff,
	// with an optional 0x prefix. Returns uppercase, colon-delimited.
	public static function fromString($data) {
		if (!is_string($data)) {
			throw new Exception(self::ERROR_ADDR_FORMAT);
		}
		$candidate = trim($data);
		if ($candidate === '') {
			throw new Exception(self::ERROR_ADDR_FORMAT);
		}
		if (stripos($candidate, '0x') === 0) {
			$candidate = substr($candidate, 2);
		}
		$candidate = str_replace(array(':', '-', '.'), '', $candidate);
		if (!preg_match('/^[a-fA-F0-9]{12}$/', $candidate)) {
			throw new Exception(self::ERROR_ADDR_FORMAT);
		}
		$candidate = strtoupper($candidate);
		return new self(implode(':', str_split($candidate, 2)));
	}

	public function toString() {
		return $this->mac;
	}

	public function __toString() {
		return $this->mac;
	}

	private function __construct($mac) {
		$this->mac = $mac;
	}
}

?>
