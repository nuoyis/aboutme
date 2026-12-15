<?php
#定义/引用调用库
#By 诺依阁<nuoyis@nuoyis.net>

#屏蔽系统报错，改用自定义报错
error_reporting(0);

#诺依阁定义库，定义各类文件数据
header('Content-type: text/html; charset=utf-8');
const CACHE_FILE = 0;
const IN_CRONLITE = true;
const yuframe = 'lovechina';

#定义文件路径
const installlock = '/../install/install.lock';
const dbconfig = '/config.php';
const vendor_medoo = '/../vendor/medoo/Medoo.php';
const yufunction = '/function.php';

#防CC攻击开关(1为session模式)
const CC_Defender = 1;

#报错提示框
const yudebug = '0';

#数据库调用（Medoo 负责连接、转义与 CRUD，上游由流水线同步）
if(!file_exists(dirname(__FILE__).vendor_medoo)){
    header('Content-type:text/html;charset=utf-8');
    echo 'error:5,缺少 vendor/medoo/Medoo.php，请重新拉取仓库';
    exit();
}
require_once dirname(__FILE__).vendor_medoo;
if(file_exists(dirname(__FILE__).dbconfig)){
    
#数据库文件
include_once dirname(__FILE__).dbconfig;

if(empty($yudbconfig['dbuser']) || empty($yudbconfig['dbpwd']) || empty($yudbconfig['dbname'])){

header('Content-type:text/html;charset=utf-8');
echo 'error:1,你还没安装!<a href="install/">点此安装</a>';
exit();
}

}else{
header('Content-type:text/html;charset=utf-8');
echo 'error:2,你还没安装!<a href="install/">点此安装</a>';
exit();
}

#判断是否安装过
if(!file_exists(dirname(__FILE__) . installlock))
{
header('Content-type:text/html;charset=utf-8');
echo 'error:3,你还没安装!<a href="install/">点此安装</a>';
exit();
}

#判断数据库连接
if(!class_exists('PDO') || !extension_loaded('pdo_mysql')){
    echo "error:4,缺少 pdo_mysql 扩展，无法连接数据库";
    exit;
}
try {
    $db = new \Medoo\Medoo([
        'type'     => 'mysql',
        'host'     => $yudbconfig['dbhost'],
        'port'     => !empty($yudbconfig['dbport']) ? (int)$yudbconfig['dbport'] : 3306,
        'database' => $yudbconfig['dbname'],
        'username' => $yudbconfig['dbuser'],
        'password' => $yudbconfig['dbpwd'],
        'charset'  => 'utf8mb4',
        'error'    => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (Throwable $e) {
    if(yudebug==1)
        echo $e->getMessage();
    else
        echo "error:4,惟依涵在连接数据库时出现错误";
    exit;
}

#函数调用
include_once dirname(__FILE__).yufunction;

#当前url
$url = (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost')
    . (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/');

#获取ip和来源
$address = GetIpFrom();
$froms   = $address[0];
$ip      = $address[1];

#获取浏览器和系统类型
$os      = get_os();
$broswer = get_broswer();
$time = date('Y-m-d H:i:s',time());
$agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';

#访问启动
session_start();
date_default_timezone_set('PRC');

#自定义报错调用
set_error_handler("yurror");
register_shutdown_function('yuerror');

#makedown解析
include dirname(__FILE__).'/Parsedown.php';
include dirname(__FILE__).'/ParsedownToc.php';
?>