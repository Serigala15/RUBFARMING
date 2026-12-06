#!/usr/bin/env php
<?php

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
date_default_timezone_set('Asia/Jakarta');

define('RED', "\x1b[38;5;203m");
define('GRN', "\x1b[38;5;114m");
define('YEL', "\x1b[38;5;179m");
define('BLU', "\x1b[38;5;39m");
define('MAG', "\x1b[38;5;170m");
define('CYN', "\x1b[38;5;39m");
define('WHT', "\x1b[38;5;255m");
define('ABU', "\x1b[38;5;245m");
define('ORG', "\x1b[38;5;208m");
define('RST', "\x1b[0m");
define('CLR', "\r\x1b[2K");

$self = isset($_SERVER['SCRIPT_FILENAME']) ? $_SERVER['SCRIPT_FILENAME'] : ((isset($_SERVER['argv'][0])) ? $_SERVER['argv'][0] : 'bot.php');
$rp = @realpath($self);
if ($rp === false || $rp === '') $rp = $self;
$BASE = dirname($rp);
if (!is_dir($BASE) || !is_writable($BASE)) $BASE = getcwd();
define('DIR_BASE', $BASE);
define('CONFIG_PATH', DIR_BASE . '/config.json');
define('COOKIE_PATH', DIR_BASE . '/cookie.txt');

$SPIN  = ['⣾⣽','⣽⣻','⣻⢿','⢿⡿','⡿⣟','⣟⣯','⣯⣷','⣷⣾'];
$SPIN1 = ['▁⣾','▂⣽','▃⣻','▄⢿','▅⡿','▆⣟','⣇⣯','█⣷','▇⣾','▆⣽','▅⣻','▄⢿','▃⡿','▂⣟','▁⣯'];
$DOTS  = ['▪','▪▪','▪▪▪','▪▪▪▪'];
$SYM   = ['🌘','🌗','🌖','🌕','🌔','🌓','🌒','🌑'];

$HOST = 'https://aviso.bz';
$UA   = 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Mobile Safari/537.36';
$SOLVER = 'https://api.waryono.my.id';

function ts(){ return date('H:i:s'); }
function clear_screen(){ echo "\x1b[2J\x1b[3J\x1b[H"; }

function logline($msg,$tag='i'){
    $ic = ['i'=>CYN.'»'.RST,'ok'=>GRN.'✓'.RST,'er'=>RED.'✗'.RST,'wr'=>RED.'⚠'.RST,
           'in'=>BLU.'●'.RST,'or'=>ORG.'●'.RST,'dbg'=>MAG.'⚙'.RST][$tag] ?? CYN.'»'.RST;
    $col = ($tag==='er'||$tag==='wr') ? RED : WHT;
    echo CLR.WHT.'['.ts().']'.RST.' '.$ic.' '.$col.$msg.RST."\n";
}

function err_blink($code,$ms=1200){
    if(stopped()) return;
    echo CLR.RED.$code.RST;
    flush();
    $end=microtime(true)+($ms/1000);
    while(microtime(true)<$end){
        if(stopped()) break;
        usleep(50000);
    }
    echo CLR;
}

function prompt($q){
    static $fp = null;
    if($fp === null){ $fp = fopen('php://stdin','r'); }
    echo $q;
    $line = fgets($fp);
    if($line === false){ if(stopped()) return ''; $GLOBALS['_EOF']=true; return ''; }
    return trim($line);
}

$GLOBALS['STOP'] = false;

function on_ctrl_c(){
    if(!$GLOBALS['STOP']){
        $GLOBALS['STOP'] = true;
        echo CLR;
    } else {
        echo CLR;
        exit(0);
    }
}
function stop_init(){
    if(function_exists('pcntl_async_signals') && function_exists('pcntl_signal')){
        pcntl_async_signals(true);
        pcntl_signal(SIGINT, 'on_ctrl_c');
        return true;
    }
    return false;
}
function stopped(){ return !empty($GLOBALS['STOP']); }

function spin($label,$secs){
    global $SPIN,$SPIN1,$SYM,$DOTS;
    $secs=(int)ceil((float)$secs);
    if($secs<=0) return;
    $start=microtime(true); $i=0;
    while(true){
        if(stopped()) break;
        $el=(int)(microtime(true)-$start);
        $left=$secs-$el;
        if($left<=0) break;
        $mm=str_pad(floor($left/60),2,'0',STR_PAD_LEFT);
        $ss=str_pad($left%60,2,'0',STR_PAD_LEFT);
        $pct=(int)round((($secs-$left)/max(1,$secs))*100);
        $c1=random_int(1,7); $c2=random_int(1,7);
        $dot=$DOTS[$el%4];
        echo CLR.' '."\x1b[1;3{$c1}m".' '.$SPIN[$i%8]."\x1b[1;37m".' '.$label.' '
            ."\x1b[1;31m".$mm.':'.$ss."\x1b[1;3{$c2}m".' '.$SYM[$i%8].' '.$SPIN1[$i%15]
            ."\x1b[1;37m".' '.$pct.'%'."\x1b[1;33m".' '.$dot.RST;
        flush(); $i++;
        usleep(100000);
    }
    echo CLR;
}
function spin_wait($label,$secs){ spin($label,$secs); }

function req($url,$post=null,$headers=[],$o=[]){
    global $UA;
    if(stopped()) return '';
    $h=['User-Agent: '.$UA,
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        'Accept-Language: id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7'];
    foreach($headers as $x) $h[]=$x;
    $body=null; $err='';
    for($try=1;$try<=3;$try++){
        $ch=curl_init($url);
        $opts=[
            CURLOPT_RETURNTRANSFER=>1,
            CURLOPT_FOLLOWLOCATION=>true,
            CURLOPT_MAXREDIRS=>5,
            CURLOPT_SSL_VERIFYPEER=>0,
            CURLOPT_SSL_VERIFYHOST=>0,
            CURLOPT_HTTPHEADER=>$h,
            CURLOPT_CONNECTTIMEOUT=>30,
            CURLOPT_TIMEOUT=>$o['timeout']??60,
            CURLOPT_COOKIEFILE=>COOKIE_PATH,
            CURLOPT_COOKIEJAR=>COOKIE_PATH,
            CURLOPT_ENCODING=>'',
            CURLOPT_NOSIGNAL=>1,
        ];
        curl_setopt_array($ch,$opts);
        if($post!==null){
            curl_setopt($ch,CURLOPT_POST,1);
            curl_setopt($ch,CURLOPT_POSTFIELDS,is_array($post)?http_build_query($post):$post);
        }
        $body=curl_exec($ch);
        $err=curl_error($ch);
        if(PHP_VERSION_ID<80500) curl_close($ch); else unset($ch);
        if($body!==false) return $body;
        if($try<3) logline('Retry '.$try.'/3'.($err!==''?' ('.$err.')':''),'dbg');
        usleep(500000);
    }
    return '';
}

function post_json($url,$arr,$referer){
    global $UA;
    if(stopped()) return '';
    $ch=curl_init($url);
    curl_setopt_array($ch,[
        CURLOPT_RETURNTRANSFER=>1,
        CURLOPT_SSL_VERIFYPEER=>0,
        CURLOPT_SSL_VERIFYHOST=>0,
        CURLOPT_POST=>1,
        CURLOPT_POSTFIELDS=>json_encode($arr),
        CURLOPT_HTTPHEADER=>[
            'User-Agent: '.$UA,
            'Content-Type: application/json',
            'Accept: application/json',
            'X-Requested-With: XMLHttpRequest',
            'Referer: '.$referer,
            'Origin: '.$GLOBALS['HOST'],
        ],
        CURLOPT_TIMEOUT=>60,
        CURLOPT_COOKIEFILE=>COOKIE_PATH,
        CURLOPT_COOKIEJAR=>COOKIE_PATH,
        CURLOPT_NOSIGNAL=>1,
    ]);
    $r=curl_exec($ch);
    if(PHP_VERSION_ID<80500) curl_close($ch); else unset($ch);
    return $r===false?'':$r;
}

function post_ajax($url,$data,$referer){
    return req($url,$data,[
        'X-Requested-With: XMLHttpRequest',
        'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
        'Origin: '.$GLOBALS['HOST'],
        'Referer: '.$referer,
        'Accept: application/json, text/javascript, */*; q=0.01',
    ]);
}

function clean_txt($s){
    $s=preg_replace('/<br\s*\/?>/i',' ',(string)$s);
    $s=strip_tags($s);
    $s=html_entity_decode($s,ENT_QUOTES,'UTF-8');
    return trim(preg_replace('/\s+/u',' ',$s));
}

function is_logged($html){
    return strpos((string)$html,'/logout')!==false || strpos((string)$html,'Выход')!==false;
}

function get_csrf($html){
    return preg_match('/name="csrf-token"\s+content="([^"]+)"/i',(string)$html,$m) ? $m[1] : '';
}

function tab_id(){
    return 'tab_'.(int)(microtime(true)*1000).'_'.substr(bin2hex(random_bytes(5)),0,8);
}

function reward($msg){
    if(preg_match('/<b>([\d.,]+)<\/b>/',(string)$msg,$m)) return $m[1];
    if(preg_match('/([\d]+[.,][\d]+)\s*руб/u',(string)$msg,$m)) return $m[1];
    return '';
}

function get_balance($html=null){
    if($html===null) $html=req($GLOBALS['HOST'].'/');
    if(preg_match('/id="new-money-ballans"[^>]*>\s*([^<]+)</i',(string)$html,$m)){
        return trim(html_entity_decode($m[1],ENT_QUOTES,'UTF-8'));
    }
    return '';
}


function solver_balance(){
    $k=$GLOBALS['APIKEY'];
    if($k==='') return null;
    $r=@file_get_contents($GLOBALS['SOLVER'].'/balance.php?apikey='.urlencode($k).'&json=1');
    $j=json_decode((string)$r,true);
    return is_array($j) && isset($j['balance']) ? (float)$j['balance'] : null;
}

function solver_err_map($code){
    $m=[
        'ERROR_KEY_DOES_NOT_EXIST'=>['no_key','API key solver kosong'],
        'ERROR_WRONG_USER_KEY'=>['no_key','API key solver salah'],
        'ERROR_ZERO_BALANCE'=>['zero','Saldo solver habis'],
        'ERROR_NO_SUCH_METHOD'=>['err','Method solver tidak dikenali'],
        'ERROR_BAD_PARAMETERS'=>['err','Parameter solver kurang'],
        'ERROR_CAPTCHA_UNSOLVABLE'=>['unsolvable','Captcha gagal diselesaikan'],
        'ERROR_TOO_MANY_REQUESTS'=>['rate','Rate limit solver (100/30s)'],
        'CAPCHA_NOT_READY'=>['wait',''],
        'CAPTCHA_NOT_READY'=>['wait',''],
    ];
    foreach($m as $k=>$v){ if(strpos($code,$k)!==false) return $v; }
    return ['err',$code];
}

function solve_captcha($sitekey,$domain,$method='hcaptcha'){
    $k=$GLOBALS['APIKEY'];
    $ctype=($method==='turnstile')?'Turnstile':'hCaptcha';
    if($k==='') return ['no_key','API key solver belum diisi'];
    $submitted=false; $id=''; $id_time=0;
    for($attempt=1;!stopped();$attempt++){
        if(!$submitted){
            $sub=post_json($GLOBALS['SOLVER'].'/in.php?json=1',[
                'apikey'=>$k,'methods'=>$method,'domain'=>$domain,'sitekey'=>$sitekey,'json'=>1,
            ],$GLOBALS['HOST'].'/');
            $j=json_decode($sub,true);
            if(!is_array($j) || empty($j['status'])){
                $code=is_array($j)?(string)($j['request']??''):$sub;
                $m=solver_err_map($code);
                if($m[0]==='no_key') return ['no_key',$m[1]];
                if($m[0]==='zero')   return ['zero',$m[1]];
                spin_wait('Waiting...',4);
                continue;
            }
            $id=(string)$j['request'];
            if($id==='' || $id==='0' || preg_match('/^[A-Z_]{4,}$/',$id)){
                spin_wait('Waiting...',3); continue;
            }
            $submitted=true; $id_time=time();
        }
        spin_wait($ctype,3);
        if((time()-$id_time)>290){ $submitted=false; continue; }
        $r=@file_get_contents($GLOBALS['SOLVER'].'/res.php?apikey='.urlencode($k).'&id='.urlencode($id).'&action=get&json=1');
        $j2=json_decode((string)$r,true);
        if(!is_array($j2)){ spin_wait('Waiting...',2); continue; }
        if(!empty($j2['status'])){
            $tok=(string)$j2['request'];
            if($tok!=='') return ['ok',$tok];
        }
        $code=is_array($j2)?(string)($j2['request']??''):(string)$r;
        if(strpos($code,'ERROR_CAPTCHA_UNSOLVABLE')!==false){
            $submitted=false; spin_wait('Waiting...',3); continue;
        }
        if(strpos($code,'ERROR')!==false){
            $m=solver_err_map($code);
            if($m[0]==='no_key') return ['no_key',$m[1]];
            if($m[0]==='zero')   return ['zero',$m[1]];
            if($m[0]!=='wait'){ $submitted=false; spin_wait('Waiting...',4); continue; }
        }
    }
    return ['stop',''];
}


function do_login($cfg){
    @unlink(COOKIE_PATH);
    $page=req($GLOBALS['HOST'].'/login');
    $csrf=get_csrf($page);
    if($csrf==='') return ['err','csrf tidak ditemukan'];
    global $UA;
    $fp='&murmur=8f2b1c9d4e6a7b3c5d8e9f0a1b2c3d4e&murmur2=&score=0.9&hashFont=9f8e7d6c5b4a39281706f5e4d3c2b1a0'
        .'&userAgent='.rawurlencode($UA)
        .'&platform=Linux%20armv8l&screenRes=393x873&langs=id-ID%2Cid%2Cen-US%2Cen'
        .'&gpu=Qualcomm~Adreno%20%28TM%29%20740&os=Android%2010&osName=Android'
        .'&browser=Chrome%20150.0.0.0%20Blink&timezone=Asia%2FJakarta&memory=8&hardwareConcurrency=8';
    $body='func=login'
        .'&username='.rawurlencode($cfg['username'])
        .'&password='.rawurlencode($cfg['password'])
        .'&csrf_token='.$csrf.$fp;
    $res=post_ajax($GLOBALS['HOST'].'/ajax/log_reg.php',$body,$GLOBALS['HOST'].'/login');
    $j=json_decode($res,true);
    if(!is_array($j) || empty($j['status'])){
        $msg='login gagal';
        if(is_array($j) && !empty($j['code'])) $msg=clean_txt($j['code']);
        return ['err',$msg];
    }
    $code=(string)($j['code'] ?? '');
    if(strpos($code,"'2fa'")!==false || strpos($code,'"2fa"')!==false){
        logline('Kode 2FA dikirim ke email.','in');
        echo CLR.WHT.'Kode 2FA  : '.RST;
        $kode=trim((string)fgets(STDIN));
        if($kode==='') return ['err','2FA kosong'];
        $r2=post_ajax($GLOBALS['HOST'].'/ajax/log_reg.php','func=2fa&code='.rawurlencode($kode),$GLOBALS['HOST'].'/2fa');
        $j2=json_decode($r2,true);
        if(!is_array($j2) || empty($j2['status'])){
            $m=is_array($j2) && !empty($j2['code']) ? clean_txt($j2['code']) : '2FA salah';
            return ['err',$m];
        }
    }
    return ['ok',''];
}

function ensure_login($cfg){
    if(($cfg['username'] ?? '')==='' || ($cfg['password'] ?? '')==='') return ['err','kredensial kosong'];
    $dash=req($GLOBALS['HOST'].'/');
    if(is_logged($dash)) return ['ok',$dash];
    $r=do_login($cfg);
    if($r[0]!=='ok') return $r;
    $dash=req($GLOBALS['HOST'].'/');
    if(!is_logged($dash)) return ['err','sesi tidak terbentuk'];
    return ['ok',$dash];
}

function keep_alive($force=false){
    $now=time();
    if(!$force && ($now-(int)($GLOBALS['_KA_T'] ?? 0))<90) return true;
    $GLOBALS['_KA_T']=$now;
    $h=req($GLOBALS['HOST'].'/');
    return is_logged($h);
}

function show_balance($new=false){
    $bal=get_balance();
    if($bal==='') return null;
    $lbl=$new?'New Balance: ':'Balance: ';
    echo CLR.WHT.'['.ts().']'.RST.' '.ORG.'●'.RST.' '.YEL.$lbl.CYN.$bal.RST."\n";
    $GLOBALS['_LASTBAL']=$bal;
    return $bal;
}

function claim_ok($rw){
    echo CLR.WHT.'['.ts().']'.RST.' '.GRN.'✓'.RST.' '.GRN.$rw.' руб has been added to your balance'.RST."\n";
    show_balance(true);
}


function fetch_surf_tasks($html){
    $out=[];
    $seen=[];
    if(!preg_match_all('/<a[^>]*class="[^"]*start-surfing-btn[^"]*"[^>]*>/i',(string)$html,$tags)) return $out;
    foreach($tags[0] as $tag){
        if(!preg_match('/data-surfing-id="(\d+)"/i',$tag,$mid)) continue;
        if(!preg_match('/data-hash="([a-f0-9]+)"/i',$tag,$mh)) continue;
        $id=$mid[1];
        if(isset($seen[$id])) continue;
        $timer=0;
        if(preg_match('/data-timer="(\d+)"/i',$tag,$mt)) $timer=(int)$mt[1];
        $seen[$id]=1;
        $out[]=['id'=>$id,'hash'=>$mh[1],'timer'=>$timer,'rew'=>''];
    }
    return $out;
}

function too_early($msg){
    return strpos($msg,'не завершено')!==false || strpos($msg,'не закончен')!==false;
}

function claim_surf($t,$tab){
    if(stopped()) return ['stop',''];
    post_ajax($GLOBALS['HOST'].'/ajax/earnings/ajax-serf.php',[
        'id'=>$t['id'],'hash'=>$t['hash'],'func'=>'go-serf',
        'auto_redirect'=>'true','tabId'=>$tab,
    ],$GLOBALS['HOST'].'/tasks-surf');
    if(stopped()) return ['stop',''];
    $wait=($t['timer']>0?$t['timer']:1)+random_int(2,4);
    spin_wait('Surfing',$wait);
    if(stopped()) return ['stop',''];
    $data=['id'=>$t['id'],'func'=>'confirm-serf','hash'=>$t['hash'],'tabId'=>$tab];
    $res=post_ajax($GLOBALS['HOST'].'/ajax/earnings/serf_status.php',$data,$GLOBALS['HOST'].'/tasks-surf');
    $j=json_decode($res,true);
    if(!is_array($j)) return ['err','respons tidak valid'];
    $msg=clean_txt((string)($j['message'] ?? 'gagal'));
    if(!empty($j['success'])) return ['ok',$msg];
    $try=0;
    while(too_early($msg) && $try<3 && !stopped()){
        $try++;
        spin_wait('Surfing',3);
        if(stopped()) return ['stop',''];
        $res=post_ajax($GLOBALS['HOST'].'/ajax/earnings/serf_status.php',$data,$GLOBALS['HOST'].'/tasks-surf');
        $j=json_decode($res,true);
        if(!is_array($j)) return ['err','respons tidak valid'];
        $msg=clean_txt((string)($j['message'] ?? 'gagal'));
        if(!empty($j['success'])) return ['ok',$msg];
    }
    return ['err',$msg];
}

function run_surf($tab){
    $html=req($GLOBALS['HOST'].'/tasks-surf');
    if(!is_logged($html)) return ['relog',0];
    $tasks=fetch_surf_tasks($html);
    if(!$tasks) return ['empty',0];
    logline('Surf','dbg');
    $n=0;
    foreach($tasks as $t){
        if(stopped()) break;
        $r=claim_surf($t,$tab);
        if($r[0]==='ok'){
            $n++;
            $rw=reward($r[1]);
            claim_ok($rw!==''?$rw:'reward');
            spin_wait('Waiting...',random_int(2,4));
        } elseif($r[0]==='stop'){
            break;
        } elseif(is_limit($r[1])){
            logline('Surf: '.$r[1],'in');
            break;
        } else {
            err_blink(clean_txt($r[1]));
            spin_wait('Waiting...',random_int(2,3));
        }
    }
    return [$n>0?'ok':'empty',$n];
}


function fetch_yt($html){
    $sid='';
    if(preg_match("/var\s+sid\s*=\s*'([^']+)'/i",(string)$html,$m)) $sid=$m[1];
    $out=[];
    $parts=preg_split('/<table id="ads-link-/',(string)$html);
    if(count($parts)<2) return [$sid,$out];
    array_shift($parts);
    $seen=[];
    foreach($parts as $p){
        if(!preg_match('/^(\d+)/',$p,$m)) continue;
        $id=$m[1];
        if(isset($seen[$id])) continue;
        $rew='';
        if(preg_match('/([\d.]+)<span class="ruble-symbol"/i',$p,$mr)) $rew=$mr[1];
        $seen[$id]=1;
        $out[]=['id'=>$id,'rew'=>$rew];
    }
    return [$sid,$out];
}

function parse_yt_payload($page){
    if(!preg_match('/reportId:\s*"(\d+)"/',(string)$page,$mr)) return null;
    if(!preg_match('/hash:\s*"([a-f0-9]+)"/',(string)$page,$mh)) return null;
    if(!preg_match('/timer:\s*"(\d+)"/',(string)$page,$mt)) return null;
    $vid='';
    if(preg_match('/videoId:\s*"([^"]*)"/',(string)$page,$mv)) $vid=$mv[1];
    return ['report_id'=>$mr[1],'hash'=>$mh[1],'timer'=>(int)$mt[1],'video_id'=>$vid];
}

function claim_yt($t,$sid,$tab){
    if(stopped()) return ['stop',''];
    $base=$GLOBALS['HOST'].'/go/create-task-view.php?id='.$t['id'].'&tabId='.$tab;
    req($base,null,['Referer: '.$GLOBALS['HOST'].'/tasks-youtube']);
    if(stopped()) return ['stop',''];
    $page=req($base.'&yt_checked=1',null,['Referer: '.$GLOBALS['HOST'].'/tasks-youtube']);
    if(stopped()) return ['stop',''];

    $payload=parse_yt_payload($page);

    if($payload===null){
        $ctype='';
        $sitekey='';
        $captchaId='';
        if(preg_match('/data-sitekey="([^"]+)"/',(string)$page,$ms) && preg_match("/captchaId\s*=\s*'([^']+)'/",(string)$page,$mc)){
            $ctype='hCaptcha'; $sitekey=$ms[1]; $captchaId=$mc[1];
        } elseif(preg_match('/data-sitekey="([^"]+)"/',(string)$page,$ms) && (strpos($page,'cf-turnstile')!==false || strpos($page,'challenges.cloudflare.com')!==false)){
            $ctype='Turnstile'; $sitekey=$ms[1];
        }
        if($ctype!=='' && $sitekey!==''){
            if($GLOBALS['APIKEY']===''){
                return ['skip',$ctype.' (api key solver kosong)'];
            }
            logline($ctype,'dbg');
            $method=($ctype==='Turnstile')?'turnstile':'hcaptcha';
            $s=solve_captcha($sitekey,'aviso.bz',$method);
            if($s[0]!=='ok') return ['err','solver: '.$s[1]];
            if($ctype==='hCaptcha'){
                $ver=post_json($GLOBALS['HOST'].'/ajax/captcha.php',[
                    'token'=>$s[1],'captcha_id'=>$captchaId,
                ],$base);
                $vj=json_decode($ver,true);
                if(is_array($vj) && isset($vj['error']) && $vj['error']){
                    return ['err','verifikasi captcha gagal'];
                }
            }
            if(stopped()) return ['stop',''];
            $page=req($base.'&yt_checked=1',null,['Referer: '.$GLOBALS['HOST'].'/tasks-youtube']);
            if(stopped()) return ['stop',''];
            $payload=parse_yt_payload($page);
        } else {
            $page=req($base.'&yt_checked=1',null,['Referer: '.$GLOBALS['HOST'].'/tasks-youtube']);
            if(stopped()) return ['stop',''];
            $payload=parse_yt_payload($page);
        }
    }

    if($payload===null) return ['err','payload video tidak ditemukan'];

    spin_wait('Watching...',max(1,$payload['timer'])+random_int(2,3));
    if(stopped()) return ['stop',''];
    $res=post_ajax($GLOBALS['HOST'].'/ajax/earnings/ajax-youtube-external.php',[
        'hash'=>$payload['hash'],'sid'=>$sid,'task_id'=>$t['id'],
        'report_id'=>$payload['report_id'],'video_id'=>$payload['video_id'],'timer'=>$payload['timer'],
    ],$GLOBALS['HOST'].'/tasks-youtube');
    $j=json_decode($res,true);
    if(!is_array($j)) return ['err','respons tidak valid'];
    if(empty($j['error'])) return ['ok',clean_txt((string)($j['html'] ?? ''))];
    return ['err',clean_txt((string)($j['html'] ?? 'gagal'))];
}

function is_limit($msg){
    $m=function_exists('mb_strtolower') ? mb_strtolower($msg,'UTF-8') : strtolower($msg);
    foreach(['лимит','недоступн','ограничен','больше не','не осталось','закончил','исчерпан'] as $k){
        if(strpos($m,$k)!==false) return true;
    }
    return false;
}

function run_youtube($tab){
    $html=req($GLOBALS['HOST'].'/tasks-youtube');
    if(!is_logged($html)) return ['relog',0];
    list($sid,$tasks)=fetch_yt($html);
    if($sid==='' || !$tasks) return ['empty',0];
    logline('Yt Watch','dbg');
    $n=0;
    foreach($tasks as $t){
        if(stopped()) break;
        $r=claim_yt($t,$sid,$tab);
        if($r[0]==='ok'){
            $n++;
            $rw=reward($r[1]);
            claim_ok($rw!==''?$rw:'reward');
            spin_wait('Waiting...',random_int(2,4));
        } elseif($r[0]==='stop'){
            break;
        } elseif($r[0]==='skip'){
            logline('Yt Watch: dilewati #'.$t['id'].' ('.$r[1].')','in');
        } elseif(is_limit($r[1])){
            logline('Yt Watch: '.$r[1],'in');
            break;
        } else {
            err_blink(clean_txt($r[1]));
            $h2=req($GLOBALS['HOST'].'/tasks-youtube');
            list($sid2,)=fetch_yt($h2);
            if($sid2!=='') $sid=$sid2;
            spin_wait('Waiting...',random_int(2,4));
        }
    }
    return [$n>0?'ok':'empty',$n];
}


function merge_cfg($a,$b){
    if(!is_array($b)) return $a;
    foreach($b as $k=>$v){
        if($v==='' || $v===null || $v===[]) continue;
        $a[$k]=$v;
    }
    return $a;
}
function load_cfg(){
    $def=['username'=>'','password'=>'','apikey'=>'','userAgent'=>''];
    if(!file_exists(CONFIG_PATH)) return $def;
    $j=json_decode((string)@file_get_contents(CONFIG_PATH),true);
    if(is_array($j)) $def=merge_cfg($def,$j);
    return $def;
}
function save_cfg($c){
    $base=[];
    if(file_exists(CONFIG_PATH)){
        $j=json_decode((string)@file_get_contents(CONFIG_PATH),true);
        if(is_array($j)) $base=merge_cfg($base,$j);
    }
    $c=merge_cfg($base,$c);
    foreach(['username','password','apikey'] as $k){ if(($c[$k] ?? '')==='' && ($base[$k] ?? '')!=='') $c[$k]=$base[$k]; }
    @file_put_contents(CONFIG_PATH,json_encode($c,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
    @chmod(CONFIG_PATH,0600);
}


function other_bot_instance(){
    $me=(int)getmypid();
    $dir=realpath(DIR_BASE);
    $found=[];
    $procs=@glob('/proc/[0-9]*',GLOB_ONLYDIR);
    if(!$procs) return $found;
    foreach($procs as $p){
        $pid=(int)basename($p);
        if($pid===$me) continue;
        $st=@file_get_contents($p.'/stat');
        if($st!==false && preg_match('/\)\s+([A-Za-z])\s/',$st,$sm)){
            if($sm[1]==='T' || $sm[1]==='t' || $sm[1]==='Z' || $sm[1]==='X') continue;
        }
        $cwd=@readlink($p.'/cwd');
        $cmd=@file_get_contents($p.'/cmdline');
        if($cwd===false||$cmd===false||$cmd==='') continue;
        $args=explode("\0",trim($cmd,"\0"));
        $exe=basename((string)($args[0] ?? ''));
        if(stripos($exe,'php')===false) continue;
        $hit=false;
        foreach($args as $a){
            if($a==='' || strlen($a)>200) continue;
            if(strpos($a,"\n")!==false || strpos($a," ")!==false) continue;
            if(basename($a)==='bot.php'){ $hit=true; break; }
        }
        if(!$hit) continue;
        if(realpath($cwd)!==$dir) continue;
        $found[]=$pid;
    }
    return $found;
}

function preflight(){
    $bad=[];
    if(!function_exists('curl_init')) $bad[]='php-curl';
    if(!function_exists('json_decode')) $bad[]='php-json';
    if(!function_exists('random_int')) $bad[]='php7+';
    if(PHP_VERSION_ID < 70100) $bad[]='php>=7.1 (sekarang '.PHP_VERSION.')';
    if(!is_writable(DIR_BASE)) $bad[]='folder tidak bisa ditulis (pindah ke folder lain / chmod 755)';
    if(!$bad) return true;
    echo "\n\x1b[41m\x1b[97m ! SYARAT BELUM TERPENUHI \x1b[0m\n\n";
    foreach($bad as $b) echo "  \x1b[31m✗\x1b[0m $b\n";
    echo "\n  Install dulu:\n  \x1b[36mpkg install php php-curl\x1b[0m\n\n";
    return false;
}

if(!preflight()) exit(1);

$GLOBALS['_OTHER']=other_bot_instance();
if($GLOBALS['_OTHER']){
    clear_screen();
    echo '  '.YEL.'!'.RST.' '.WHT.'Bot lain masih jalan di folder ini'.RST."\n\n";
    echo '  '.ABU.'PID : '.RST.YEL.implode(', ',$GLOBALS['_OTHER']).RST."\n\n";
    echo '  '.ABU.'Tutup dulu jendela bot yang lama'.RST."\n";
    echo '  '.ABU.'(Ctrl+C di situ), baru run lagi.'.RST."\n\n";
    exit(1);
}

stop_init();

$CFG=load_cfg();
$GLOBALS['CFG']=$CFG;
$GLOBALS['UA']=$CFG['userAgent'] ?: $UA;
$GLOBALS['HOST']=$HOST;
$GLOBALS['APIKEY']=$CFG['apikey'] ?? '';
$GLOBALS['SOLVER']=$SOLVER;

clear_screen();

function need_input(){
    if(empty($GLOBALS['_EOF'])) return true;
    echo CLR.WHT.'Input tidak tersedia. Jalankan langsung di terminal.'.RST."\n";
    exit(1);
}

$setup=false;
if($CFG['username']==='' || $CFG['password']===''){
    echo WHT.'Skibidixxx Apikey : '.RST;
    $k=trim(prompt(''));
    need_input();
    echo WHT.'Username : '.RST;
    $u=trim(prompt(''));
    need_input();
    echo WHT.'Password : '.RST;
    $p=trim(prompt(''));
    need_input();
    if($k!=='') $CFG['apikey']=$k;
    if($u!=='') $CFG['username']=$u;
    if($p!=='') $CFG['password']=$p;
    $setup=true;
}
if($setup){
    save_cfg($CFG);
    $GLOBALS['CFG']=$CFG;
    $GLOBALS['UA']=$CFG['userAgent'] ?: $UA;
    $GLOBALS['APIKEY']=$CFG['apikey'] ?? '';
    usleep(1200000);
    clear_screen();
}


while(true){
    if(stopped()){ echo "\n"; exit(0); }

    $r=ensure_login($CFG);
    if($r[0]!=='ok'){
        logline('Login: '.$r[1],'er');
        need_input();
        echo CLR.WHT.'Username : '.RST;
        $u=trim(prompt(''));
        need_input();
        echo CLR.WHT.'Password : '.RST;
        $p=trim(prompt(''));
        need_input();
        if($u!=='' && $p!==''){
            $CFG['username']=$u;
            $CFG['password']=$p;
            save_cfg($CFG);
            $GLOBALS['CFG']=$CFG;
            clear_screen();
            continue;
        }
        continue;
    }
    $GLOBALS['_KA_T']=time();

    if(empty($GLOBALS['_BAL_SHOWN'])){
        $bal=get_balance($r[1]);
        if($bal!==''){
            show_balance(false);
            $GLOBALS['_BAL_SHOWN']=true;
            echo "\n";
        }
    }

    $tab=tab_id();

    $r1=run_surf($tab);
    if(stopped()){ echo "\n"; exit(0); }
    if($r1[0]==='relog'){ continue; }

    $r2=run_youtube($tab);
    if(stopped()){ echo "\n"; exit(0); }
    if($r2[0]==='relog'){ continue; }

    if($r1[0]==='empty' && $r2[0]==='empty'){
        if(empty($GLOBALS['_IDLE'])){
            logline('Tidak ada task. Menunggu task baru...','in');
            $GLOBALS['_IDLE']=true;
        }
        spin_wait('Waiting...',60+random_int(13,18));
    } else {
        $GLOBALS['_IDLE']=false;
        spin_wait('Waiting...',random_int(3,6));
    }
}
