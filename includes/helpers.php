<?php
if (!defined('ABSPATH')) exit;

function gmcm_sanitize_hex($v){ $v = trim((string)$v); return preg_match('/^#?[0-9a-fA-F]{3,6}$/',$v)?('#'===substr($v,0,1)?$v:'#'.$v):''; }
function gmcm_bool($v){ return !empty($v) && ($v===true || $v==='1' || $v===1 || $v==='on' ); }
