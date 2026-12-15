<?php
// /login/ 统一入口：未安装时由 define.php 拦截，已安装则跳到登录页
require_once __DIR__ . '/../admin/_core.php';
header('Location: login.php');
exit;