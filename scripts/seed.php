<?php
/**
 * 시험 계정·샘플 데이터 넣기(CLI) — 로직은 www/plugin/bsns/seed.php 의 bsns_seed().
 *   php scripts/seed.php [--force]
 */
require __DIR__ . '/_bootstrap.php';
include_once G5_PLUGIN_PATH . '/bsns/seed.php';
bsns_seed('cli_say', in_array('--force', $argv, true));
