<?php
#函数调用库
#By 诺依阁<nuoyis@nuoyis.net>

#屏蔽系统报错，改用自定义报错
$printf = "";

//报错提示类
function yuerror()
{
$randerror=rand(1,50);
if(!is_null($error = error_get_last())){
echo '<p id="zhandian-error'.$randerror.'" style="display: flex;top:0;background:#66CCFF;margin:0;text-align: center;width: 100%;">';
 if (yudebug == 1) {
 $printf = '<b>惟依涵框架V3.0-开发模式<br /><b>惟依涵在检查程序时遇到错误：<br />Type:' . $error['type'] . ' Msg: ' . $error['message'] . ' in ' . $error['file'] . ' on line ' . $error['line'] . '</b>';
 echo $printf;
}else{
 $printf = '惟依涵框架V3.0-用户模式<br />本站点出现错误，请联系站长处理';
 echo $printf;
 echo '</p>';
 echo '<script type="text/javascript">$(function(){$("#zhandian-error'.$randerror.'").delay(10000).hide(1000);}); </script>';
   }
}
}

function yurror($errno, $errstr, $errfile, $errline)
{
  $randrror=rand(50,100);
  echo '<p id="zhandian-error'.$randrror.'" style="display: flex;top:0;background:#66CCFF;margin:0;text-align: center;width: 100%;">';
  if (yudebug == 1) {
       $printf = '<b>惟依涵框架V3.0-开发模式<br />惟依涵在检查程序时遇到错误：<br />文件:'.$errfile.'行数：'.$errline.',问题:'.$errstr.'</b>';
  }else{
       $printf = '惟依涵框架V3.0-用户模式<br />本站点出现错误，请联系站长处理';
       echo '<script type="text/javascript">$(function(){$("#zhandian-error'.$randrror.'").delay(10000).hide(1000);}); </script>';
  }
       echo $printf;
       echo '</p>';
}

//获取浏览器信息类
function get_broswer(){
    $sys = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    $exp[0] = "未知浏览器";
    $exp[1] = "";
    if (stripos($sys, "Firefox/") > 0) {
        preg_match("/Firefox\/([^;)]+)+/i", $sys, $b);
        $exp[0] = "Firefox";
        $exp[1] = $b[1];  //获取火狐浏览器的版本号
    } elseif (stripos($sys, "Maxthon") > 0) {
        preg_match("/Maxthon\/([\d\.]+)/", $sys, $aoyou);
        $exp[0] = "傲游";
        $exp[1] = $aoyou[1];
    } elseif (stripos($sys, "Baiduspider") > 0) {
        $exp[0] = "百度";
        $exp[1] = '蜘蛛';
    }elseif (stripos($sys, "YisouSpider") > 0) {
        $exp[0] = "一搜";
        $exp[1] = '蜘蛛';
    }elseif (stripos($sys, "Googlebot") > 0) {
        $exp[0] = "谷歌";
        $exp[1] = '蜘蛛';
    }elseif (stripos($sys, "Android 4.3") > 0) {
        $exp[0] = "安卓";
        $exp[1] = '4.3';
    }
    elseif (stripos($sys, "MSIE") > 0) {
        preg_match("/MSIE\s+([^;)]+)+/i", $sys, $ie);
        $exp[0] = "IE";
        $exp[1] = $ie[1];  //获取IE的版本号
    } elseif (stripos($sys, "OPR") > 0) {
        preg_match("/OPR\/([\d\.]+)/", $sys, $opera);
        $exp[0] = "Opera";
        $exp[1] = $opera[1];
    } elseif(stripos($sys, "Edge") > 0) {
        //win10 Edge浏览器 添加了chrome内核标记 在判断Chrome之前匹配
        preg_match("/Edge\/([\d\.]+)/", $sys, $Edge);
        $exp[0] = "Edge";
        $exp[1] = $Edge[1];
    } elseif (stripos($sys, "Chrome") > 0) {
        preg_match("/Chrome\/([\d\.]+)/", $sys, $google);
        $exp[0] = "Chrome";
        $exp[1] = $google[1];  //获取google chrome的版本号
    } elseif(stripos($sys,'rv:')>0 && stripos($sys,'Gecko')>0){
        preg_match("/rv:([\d\.]+)/", $sys, $IE);
        $exp[0] = "IE";
        $exp[1] = $IE[1];
    }else if(stripos($sys,'AhrefsBot')>0){
        $exp[0] = "AhrefsBot";
        $exp[1] = '蜘蛛';
    }else if(stripos($sys,'Safari')>0){
        preg_match("/([\d\.]+)/", $sys, $safari);
        $exp[0] = "Safari";
        $exp[1] = $safari[1];
    }else if(stripos($sys,'bingbot')>0){
        $exp[0] = "必应";
        $exp[1] = '蜘蛛';
    }else if(stripos($sys,'WinHttp')>0){
        $exp[0] = "windows";
        $exp[1] = 'WinHttp 请求接口工具';
    }else if(stripos($sys,'iPhone OS 10')>0){
        $exp[0] = "iPhone";
        $exp[1] = 'OS 10';
    }else if(stripos($sys,'Sogou')>0){
        $exp[0] = "搜狗";
        $exp[1] = '蜘蛛';
    }else if(stripos($sys,'HUAWEIM')>0){
        $exp[0] = "华为";
        $exp[1] = '手机端';
    }else if(stripos($sys,'Dalvik')>0){
        $exp[0] = "安卓";
        $exp[1] = 'Dalvik虚拟机';
    }else if(stripos($sys,'Mac OS X 10')>0){
        $exp[0] = "MAC";
        $exp[1] = 'OS X10';
    }else if(stripos($sys,'Opera/9.8')>0){
        $exp[0] = "Opera";
        $exp[1] = '9.8';
    }else if(stripos($sys,'JikeSpider')>0){
        $exp[0] = "即刻";
        $exp[1] = '蜘蛛';
    }else if(stripos($sys,'Baiduspider')>0){
        $exp[0] = "百度";
        $exp[1] = '蜘蛛';
    }
    else {
        $exp[0] = $sys;
        $exp[1] = "";
    }
    return $exp[0].' '.$exp[1];
}
 
//获取操作系统信息
function get_os(){
    $agent = empty($_SERVER['HTTP_USER_AGENT']) ? '未知' : $_SERVER['HTTP_USER_AGENT'];
    $os = false;
    if (preg_match('/win/i', $agent) && preg_match('/nt 6.0/i', $agent))
    {
        $os = 'Windows Vista';
    }
    else if (preg_match('/win/i', $agent) && preg_match('/nt 6.1/i', $agent))
    {
        $os = 'Windows 7';
    }
    else if (preg_match('/win/i', $agent) && preg_match('/nt 6.2/i', $agent))
    {
        $os = 'Windows 8';
    }else if(preg_match('/win/i', $agent) && preg_match('/nt 10.0/i', $agent))
    {
        $os = 'Windows 10';#添加win10判断
    }else if (preg_match('/win/i', $agent) && preg_match('/nt 5.1/i', $agent))
    {
        $os = 'Windows XP';
    }
    else if (preg_match('/win/i', $agent) && preg_match('/nt 5/i', $agent))
    {
        $os = 'Windows 2000';
    }
    else if (preg_match('/win/i', $agent) && preg_match('/nt/i', $agent))
    {
        $os = 'Windows NT';
    }
    else if (preg_match('/win/i', $agent) && preg_match('/32/i', $agent))
    {
        $os = 'Windows 32';
    }
    else if (preg_match('/linux/i', $agent))
    {
        $os = 'Linux';
    }
    else if (preg_match('/unix/i', $agent))
    {
        $os = 'Unix';
    }
    else if (preg_match('/sun/i', $agent) && preg_match('/os/i', $agent))
    {
        $os = 'SunOS';
    }
    else if (preg_match('/ibm/i', $agent) && preg_match('/os/i', $agent))
    {
        $os = 'IBM OS/2';
    }
    else if (preg_match('/Mac/i', $agent) && preg_match('/PC/i', $agent))
    {
        $os = 'Macintosh';
    }
    else if (preg_match('/PowerPC/i', $agent))
    {
        $os = 'PowerPC';
    }
    else if (preg_match('/AIX/i', $agent))
    {
        $os = 'AIX';
    }
    else if (preg_match('/HPUX/i', $agent))
    {
        $os = 'HPUX';
    }
    else if (preg_match('/NetBSD/i', $agent))
    {
        $os = 'NetBSD';
    }
    else if (preg_match('/BSD/i', $agent))
    {
        $os = 'BSD';
    }
    else if (preg_match('/OSF1/i', $agent))
    {
        $os = 'OSF1';
    }
    else if (preg_match('/IRIX/i', $agent))
    {
        $os = 'IRIX';
    }
    else if (preg_match('/FreeBSD/i', $agent))
    {
        $os = 'FreeBSD';
    }
    else if (preg_match('/teleport/i', $agent))
    {
        $os = 'teleport';
    }
    else if (preg_match('/flashget/i', $agent))
    {
        $os = 'flashget';
    }
    else if (preg_match('/webzip/i', $agent))
    {
        $os = 'webzip';
    }
    else if (preg_match('/offline/i', $agent))
    {
        $os = 'offline';
    }else if (preg_match('/iPhone OS 8/i', $agent))
    {
        $os = 'iOS 8';
    }else if (preg_match('/YisouSpider/i', $agent))
    {
        $os = '一搜引擎';
    }else if (preg_match('/Yahoo! Slurp/i', $agent))
    {
        $os = '雅虎引擎';
    }else if (preg_match('/iPhone OS 6/i', $agent))
    {
        $os = 'iOS 6';
    }
    else if (preg_match('/Baiduspider/i', $agent))
    {
        $os = '百度引擎';
    }else if (preg_match('/iPhone OS 10/i', $agent))
    {
        $os = 'iOS 10';
    }else if (preg_match('/Mac OS X 10/i', $agent))
    {
        $os = 'Mac OS 10';
    }
    else if (preg_match('/Ahrefs/i', $agent))
    {
        $os = 'Ahrefs SEO 引擎';
    }
    else if (preg_match('/JikeSpider/i', $agent))
    {
        $os = '即刻引擎';
    }else if (preg_match('/Googlebot/i', $agent))
    {
        $os = '谷歌引擎';
    }else if(preg_match('/bingbot/i',$agent)){
        $os = '必应引擎';
    }else if(preg_match('/iPhone OS 7/i',$agent)){
        $os = 'iOS 7';
    }else if(preg_match('/Sogou web spider/i',$agent)){
        $os = '搜狗引擎';
    }else if(preg_match('/IP-Guide.com Crawler/i',$agent)){
        $os = 'IP-Guide Crawler 引擎';
    }else if(preg_match('/VenusCrawler/i',$agent)){
        $os = 'VenusCrawler 引擎';
    }
    else{
        $os = $agent;
    }
    return $os;
}

function GetIps(){  
      $realip = '';  
      $unknown = 'unknown';  
      if (isset($_SERVER)){  
          if(isset($_SERVER['HTTP_X_FORWARDED_FOR']) && !empty($_SERVER['HTTP_X_FORWARDED_FOR']) && strcasecmp($_SERVER['HTTP_X_FORWARDED_FOR'], $unknown)){  
              $arr = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);  
              foreach($arr as $ip){  
                  $ip = trim($ip);  
                  if ($ip != 'unknown'){  
                      $realip = $ip;  
                      break;  
                  }  
              }  
          }else if(isset($_SERVER['HTTP_CLIENT_IP']) && !empty($_SERVER['HTTP_CLIENT_IP']) && strcasecmp($_SERVER['HTTP_CLIENT_IP'], $unknown)){  
              $realip = $_SERVER['HTTP_CLIENT_IP'];  
          }else if(isset($_SERVER['REMOTE_ADDR']) && !empty($_SERVER['REMOTE_ADDR']) && strcasecmp($_SERVER['REMOTE_ADDR'], $unknown)){  
              $realip = $_SERVER['REMOTE_ADDR'];  
          }else{  
              $realip = $unknown;  
          }  
      }else{  
          if(getenv('HTTP_X_FORWARDED_FOR') && strcasecmp(getenv('HTTP_X_FORWARDED_FOR'), $unknown)){  
              $realip = getenv("HTTP_X_FORWARDED_FOR");  
          }else if(getenv('HTTP_CLIENT_IP') && strcasecmp(getenv('HTTP_CLIENT_IP'), $unknown)){  
              $realip = getenv("HTTP_CLIENT_IP");  
          }else if(getenv('REMOTE_ADDR') && strcasecmp(getenv('REMOTE_ADDR'), $unknown)){  
              $realip = getenv("REMOTE_ADDR");  
          }else{  
              $realip = $unknown;  
          }  
      }  
      $realip = preg_match("/[\d\.]{7,15}/", $realip, $matches) ? $matches[0] : $unknown;  
      return $realip;  
  }  
    
  function GetIpFrom($ip = ''){
      if(empty($ip)){
          $ip = GetIps();
      }

      // 未安装 IP 库或数据库异常时也要返回可用结果，避免上层出现空数组
      $address = array("未找到该IP地址,请提交给我们完善数据库", $ip);

      global $db, $yudbconfig;

      // 正常情况下 define.php 已经建立好 Medoo 连接；这里只做兜底
      if (!($db instanceof \Medoo\Medoo)) {
          if (!isset($yudbconfig)) {
              include_once dirname(__FILE__).'/config.php';
          }
          require_once dirname(__FILE__).'/../vendor/medoo/Medoo.php';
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
              return $address;
          }
      }

      try {
          // 先确认 IP 库是否导入，避免每次请求都抛异常
          $check = $db->query('SHOW TABLES LIKE ' . $db->quote('xwipadress'));
          if (!$check || $check->fetch(PDO::FETCH_NUM) === false) {
              return $address;
          }

          // SELECT * FROM xwipadress WHERE INET_ATON(:ip) BETWEEN ipstart AND ipend
          $stmt = $db->query(
              'SELECT * FROM xwipadress WHERE INET_ATON(:ip) BETWEEN ipstart AND ipend LIMIT 1',
              [':ip' => $ip]
          );
          $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
          if (is_array($row) && isset($row['ipadress'])) {
              $address[0] = $row['ipadress'];
          }
      } catch (Throwable $e) {
          // IP 库缺失或查询失败时保持默认文案
      }
      return $address;
  }

  /**
   * 渲染「站点资讯」系统块的访问信息。
   * @param array $info ip/froms/add_time/system/browser
   * @param bool $includeAds 是否输出 AdSense 代码（API 场景不需要）
   */
  function nuo_webconfig_html(array $info, bool $includeAds = true): string
  {
      $e = function ($value) {
          return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
      };
      $html = '<p id="musicdg"></p>'
          . '<p>你的IP:' . $e($info['ip'] ?? '') . '</p>'
          . '<p>你来自:' . $e($info['froms'] ?? '') . '</p>'
          . '<p>访问时间:' . $e($info['add_time'] ?? '') . '</p>'
          . '<p>上次访问时间:维护中</p>'
          . '<p>你的系统:' . $e($info['system'] ?? '') . '</p>'
          . '<p>你的浏览器内核:' . $e($info['browser'] ?? '') . '</p>';
      if ($includeAds) {
          $html .= '<ins class="adsbygoogle" style="display:block" data-ad-client="ca-pub-4015694772463475" data-ad-slot="8371555862" data-ad-format="auto" data-full-width-responsive="true"><hr></ins>'
              . '<script>(adsbygoogle = window.adsbygoogle || []).push({});</script>';
      }
      return $html;
  }

  /**
   * 读取 sections.json，渲染每个栏目的 Markdown，供 PHP 模板和 JSON API 共用。
   * @return array<int, array{slug:string,title:string,system:bool,html:string}>
   */
  function nuo_load_site_sections(array $ipInfo, bool $includeAds = true): array
  {
      $mdDir = dirname(__FILE__) . '/nuoyis-web-md';
      $sections = [];
      $sectionsFile = $mdDir . '/sections.json';
      if (is_file($sectionsFile)) {
          $decoded = json_decode((string)file_get_contents($sectionsFile), true);
          if (is_array($decoded)) {
              $sections = $decoded;
          }
      }
      if (!$sections) {
          $sections = [
              ['slug' => 'webconfig', 'title' => '站点资讯', 'file' => 'webconfig.md', 'system' => true, 'visible' => true, 'sort' => 10],
              ['slug' => 'experence', 'title' => '个人简介', 'file' => 'experence.md', 'system' => false, 'visible' => true, 'sort' => 20],
              ['slug' => 'skill', 'title' => '会的方向', 'file' => 'skill.md', 'system' => false, 'visible' => true, 'sort' => 30],
              ['slug' => 'jianzhanlist', 'title' => '建站历史', 'file' => 'jianzhanlist.md', 'system' => false, 'visible' => true, 'sort' => 40],
              ['slug' => 'project', 'title' => '开源项目', 'file' => 'project.md', 'system' => false, 'visible' => true, 'sort' => 50],
              ['slug' => 'friend', 'title' => '合作企业', 'file' => 'friend.md', 'system' => false, 'visible' => true, 'sort' => 60],
          ];
      }

      $sections = array_values(array_filter($sections, function ($section) {
          return is_array($section)
              && !empty($section['visible'])
              && !empty($section['slug'])
              && !empty($section['title']);
      }));
      usort($sections, function ($a, $b) {
          return ((int)($a['sort'] ?? 0)) <=> ((int)($b['sort'] ?? 0));
      });

      $parsedown = class_exists('\ParsedownToC')
          ? new \ParsedownToC()
          : new \Parsedown();

      $result = [];
      foreach ($sections as $section) {
          $slug = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$section['slug']);
          if ($slug === '') {
              continue;
          }
          $title = trim((string)$section['title']);
          if ($title === '') {
              continue;
          }
          $html = '';
          if (!empty($section['system'])) {
              $html .= nuo_webconfig_html($ipInfo, $includeAds);
          }
          $file = basename((string)($section['file'] ?? ''));
          if ($file !== '' && preg_match('/^[a-zA-Z0-9_-]+\.md$/', $file) && is_file($mdDir . '/' . $file)) {
              $html .= $parsedown->body((string)file_get_contents($mdDir . '/' . $file));
          }
          $result[] = [
              'slug'   => $slug,
              'title'  => $title,
              'system' => !empty($section['system']),
              'html'   => $html,
          ];
      }
      return $result;
  }

  /**
   * 记录一次访客（小时级限流），供 JSON API 使用。
   */
  function nuo_record_visit($db, array $data, int $limit = 50): bool
  {
      try {
          $count = $db->count('yuip', [
              'ip' => $data['ip'] ?? '',
              'add_time[>=' => date('Y-m-d H:00:00'),
          ]);
          if ($count > $limit) {
              return false;
          }
          $db->insert('yuip', $data);
          return true;
      } catch (Throwable $e) {
          return false;
      }
  }
?>
