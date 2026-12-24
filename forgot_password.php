<?php
use PHPMailer\PHPMailer\PHPMailer;
ini_set('display_errors','0');
session_start(['cookie_secure'=>1,'cookie_httponly'=>1,'cookie_samesite'=>'Lax','use_strict_mode'=>1]);
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
if (isset($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }

function resetRedirect($note='') {
    $_SESSION['rp_note']=$note;
    header('Location: forgot_password.php',true,303);
    exit;
}
function resetPost($key) {
    return is_string($_POST[$key]??null) ? $_POST[$key] : '';
}
function resetQuery($db,$sql,$types='',...$args) {
    $s=$db->prepare($sql);
    if ($types) $s->bind_param($types,...$args);
    $s->execute();
    return $s;
}
function resetAllowed($db,$subject,$maximum) {
    $key=hash('sha256', $subject.'|'.intdiv(time(),900));
    resetQuery($db,'INSERT INTO studytrack_reset_limits(bucket,hits,expires) VALUES (?,1,UNIX_TIMESTAMP()+1800) ON DUPLICATE KEY UPDATE hits=hits+1','s',$key);
    $row=resetQuery($db,'SELECT hits FROM studytrack_reset_limits WHERE bucket=?','s',$key)->get_result()->fetch_assoc();
    return $row && $row['hits'] <= $maximum;
}
function resetBinding($row,$token) {
    return hash_hmac('sha256',$row['email']."\0".$row['password_hash'],$token);
}
// Store only a short status and a UTC time. No address, password, link or server text.
function resetStatus($db,$status) {
    try {
        $sql="INSERT INTO studytrack_mail_status (id,checked_utc,mail_status) VALUES (1,UTC_TIMESTAMP(),?) ON DUPLICATE KEY UPDATE checked_utc=UTC_TIMESTAMP(), mail_status=?";
        try {
            resetQuery($db,$sql,'ss',$status,$status);
        } catch (Throwable $missing) {
            if ((int)$missing->getCode() !== 1146) throw $missing;
            $db->query("CREATE TABLE IF NOT EXISTS studytrack_mail_status (id TINYINT PRIMARY KEY, checked_utc DATETIME NOT NULL, mail_status VARCHAR(48) NOT NULL) ENGINE=InnoDB");
            resetQuery($db,$sql,'ss',$status,$status);
        }
    } catch(Throwable $ignored) {
        error_log('StudyTrack mail status: '.$status);
    }
}
function resetMailFailure($error){
    $message=strtolower($error->getMessage());
    if ($error instanceof ParseError || $error instanceof Error) return 'MAILER_PHP_ERROR';
    foreach ([
        'authenticate'=>'SMTP_AUTH_FAILED','535 '=>'SMTP_AUTH_FAILED',
        'starttls'=>'TLS_FAILED','certificate'=>'TLS_FAILED',
        'connect'=>'SMTP_CONNECTION_FAILED','recipients failed'=>'RECIPIENT_REJECTED',
        'data not accepted'=>'MESSAGE_REJECTED','from address failed'=>'SENDER_REJECTED',
        'invalid address'=>'ADDRESS_INVALID'
    ] as $part=>$status) {
        if(strpos($message,$part)!==false)return $status;
    }
    return 'MAILER_FAILED';
}
function resetSend($cfg,$recipient,$code) {
    require_once __DIR__.'/Exception.php';
    require_once __DIR__.'/PHPMailer.php';
    require_once __DIR__.'/SMTP.php';
    $mail=new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host=$cfg['host'];
    $mail->Port=$cfg['port'];
    $mail->Timeout=10;
    $mail->SMTPAuth=true;
    $mail->SMTPSecure=PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Username=$cfg['username'] ?: $cfg['sender'];
    $mail->Password=$cfg['secret'];
    if (strtolower($cfg['host'])==='smtp.gmail.com') {
        $mail->Password=preg_replace('/\s+/', '', $cfg['secret']);
    }
    $mail->setFrom($cfg['sender'],'CSU StudyTrack');
    $mail->addAddress($recipient);
    $mail->Subject='Your CSU StudyTrack verification code';
    $mail->Body="Your StudyTrack password reset code is ".$code.".\r\n\r\n".
        "Enter it in the same browser where you requested it within 10 minutes. ".
        "Never share this code. StudyTrack will never ask for it by email or chat. ".
        "If you did not request a password reset, ignore this message.";
    $mail->send();
}
function otpToken($key,$code) {
    return hash_hmac('sha256',$code,$key);
}
function resetRequest($db,$cfg,$address,$key) {
    $db->query('DELETE FROM studytrack_resets WHERE expires<=UNIX_TIMESTAMP() LIMIT 100');
    $db->query('DELETE FROM studytrack_reset_limits WHERE expires<=UNIX_TIMESTAMP() LIMIT 100');
    if (!resetAllowed($db,'ip:'.($_SERVER['REMOTE_ADDR']??'unknown'),15)) {resetStatus($db,'IP_LIMIT');return;}
    $res=resetQuery($db,'SELECT user_id,email,password_hash FROM users WHERE email=? LIMIT 2','s',$address)->get_result();
    if ($res->num_rows!==1) {resetStatus($db,'NO_UNIQUE_ACCOUNT');return;}
    $row=$res->fetch_assoc();
    if (!resetAllowed($db,'user:'.$row['user_id'],3)) {resetStatus($db,'ACCOUNT_LIMIT');return;}
    $code=sprintf('%06d',random_int(0,999999));
    $token=otpToken($key,$code);
    $digest=hash('sha256',$token);
    resetQuery($db,'INSERT INTO studytrack_resets(digest,user_id,binding,expires) VALUES(?,?,?,UNIX_TIMESTAMP()+600)',
        'sis',$digest,$row['user_id'],resetBinding($row,$token));
    try {
        resetStatus($db,'SENDING');
        resetSend($cfg,$row['email'],$code);
        resetStatus($db,'SMTP_ACCEPTED');
    } catch (Throwable $e) {
        resetStatus($db,resetMailFailure($e));
        resetQuery($db,'DELETE FROM studytrack_resets WHERE digest=?','s',$digest);
        error_log('StudyTrack reset mail failed. Check SMTP settings. Code '.(int)$e->getCode());
    }
}
function resetApply($db,$token,$new) {
    $db->begin_transaction();
    try {
        $row=resetQuery($db,'SELECT u.user_id,u.email,u.password_hash,r.binding FROM studytrack_resets r JOIN users u ON u.user_id=r.user_id WHERE r.digest=? AND r.expires>UNIX_TIMESTAMP() FOR UPDATE','s',hash('sha256',$token))->get_result()->fetch_assoc();
        if (!$row || !hash_equals($row['binding'],resetBinding($row,$token))) {
            $db->rollback();
            return false;
        }
        $id=$row['user_id'];
        $hash=password_hash($new,PASSWORD_DEFAULT);
        if (!$hash) throw new RuntimeException();
        resetQuery($db,'UPDATE users SET password_hash=? WHERE user_id=?','si',$hash,$id);
        resetQuery($db,'DELETE FROM studytrack_remember WHERE user_id=?','i',$id);
        resetQuery($db,'DELETE FROM studytrack_resets WHERE user_id=?','i',$id);
        $db->commit();
        return true;
    } catch(Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

// Each request has a new, private browser-session key. The database holds
// only a digest and the account binding. Legacy reset links grant no access.
function otpCheck($db,&$challenge,$code) {
    if (!$challenge || $challenge['until']<=time() || $challenge['left']<1) return false;
    --$challenge['left'];
    if (!preg_match('/\A[0-9]{6}\z/',$code)) return false;
    $token=otpToken($challenge['key'],$code);
    $row=resetQuery($db,'SELECT digest FROM studytrack_resets WHERE digest=? AND expires>UNIX_TIMESTAMP()','s',hash('sha256',$token))->get_result()->fetch_assoc();
    return $row ? $token : false;
}
function otpClear() {
    unset($_SESSION['st_code'],$_SESSION['st_grant'],$_SESSION['rp_csrf']);
}
function otpIssue($db,$cfg,$address) {
    $wait=($_SESSION['st_next']??0)-time();
    if ($wait>0) resetRedirect("Wait $wait seconds before requesting another code.");
    $start=microtime(true);
    otpClear();
    $key=bin2hex(random_bytes(32));
    $_SESSION['st_next']=time()+60;
    $_SESSION['st_code']=['email'=>$address,'key'=>$key,'until'=>time()+600,'left'=>5];
    resetStatus($db,'REQUEST_RECEIVED');
    try { resetRequest($db,$cfg,$address,$key); }
    catch(Throwable $e) { resetStatus($db,'REQUEST_ERROR'); throw $e; }
    $delay=2.0-(microtime(true)-$start);
    if ($delay>0) usleep((int)($delay*1000000));
    resetRedirect('If the address is registered and the request is allowed, check your email for a code. Use only the latest code from this browser.');
}
unset($_SESSION['rp_token']);
if (isset($_GET['token'])) resetRedirect('Link recovery has been replaced. Please request a code.');
$note=$_SESSION['rp_note']??'';
unset($_SESSION['rp_note']);
if (($_SESSION['st_grant']['until']??PHP_INT_MAX)<=time() || ($_SESSION['st_code']['until']??PHP_INT_MAX)<=time()) {
    otpClear();
    $note='Your code has expired. Request another one.';
}
$step=isset($_SESSION['st_grant'])?'save':(isset($_SESSION['st_code'])?'verify':'send');
$_SESSION['rp_csrf']=$_SESSION['rp_csrf']??bin2hex(random_bytes(32));
$cfg=require __DIR__.'/reset_mail.php';
$enabled=$step!=='send' || (filter_var($cfg['sender'],FILTER_VALIDATE_EMAIL) && $cfg['secret']!=='');
if (!$enabled) $note='Email recovery is unavailable. Please contact the site administrator.';
if ($enabled && $_SERVER['REQUEST_METHOD']==='POST') {
    if (!hash_equals($_SESSION['rp_csrf'],resetPost('csrf'))) resetRedirect('The form changed. Please try again.');
    $action=resetPost('action');
    if ($action==='restart') { otpClear(); resetRedirect(); }
    if ($action!==$step && !($step==='verify' && $action==='resend')) resetRedirect('Please use the current form.');
    try {
        $db=(static function(){require __DIR__.'/config/database.php';return $conn;})();
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        if ($step==='save') {
            $token=$_SESSION['st_grant']['token'];
            $new=resetPost('new_password');
            if (strlen($new)<12 || strlen($new)>72 || strpos($new,chr(0))!==false)
                resetRedirect('Use a password between 12 and 72 bytes.');
            if ($new!==resetPost('confirm')) resetRedirect('Passwords do not match. Try again.');
            $changed=resetApply($db,$token,$new);
            otpClear();
            if (!$changed) resetRedirect('Recovery expired or your account changed. Request a new code.');
            session_regenerate_id(true);
            $_SESSION['success']='Password updated. Log in with your new password.';
            header('Location: index.php',true,303);
            exit;
        }
        if ($action==='verify') {
            $challenge=&$_SESSION['st_code'];
            $token=otpCheck($db,$challenge,trim(resetPost('code')));
            if (!$token) {
                if ($challenge['left']<=0) {
                    otpClear();
                    resetRedirect('Attempt limit reached. Request a new code.');
                }
                resetRedirect('Invalid or expired code. Attempts remaining: '.$challenge['left']);
            }
            $until=$challenge['until'];
            otpClear();
            if (!session_regenerate_id(true)) throw new RuntimeException();
            $_SESSION['st_grant']=['token'=>$token,'until'=>$until];
            resetRedirect();
        }
        $address=$action==='resend'?$_SESSION['st_code']['email']:trim(resetPost('email'));
        if (!filter_var($address,FILTER_VALIDATE_EMAIL) || strlen($address)>150) resetRedirect('Enter your registered email address.');
        otpIssue($db,$cfg,$address);
    } catch(Throwable $e) {
        error_log('StudyTrack recovery error '.(int)$e->getCode());
        resetRedirect('Recovery is temporarily unavailable. Please try again later.');
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Password recovery | CSU StudyTrack</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;font:16px/1.5 "Segoe UI",sans-serif;color:#183d31;background:radial-gradient(ellipse at 95% 0,#ffedb6,transparent 60%),linear-gradient(140deg,#a9d4bf,#edf6e9 54%,#88c5b1)}
main{background:#ffffff9e;border:1px solid white;box-shadow:0 25px 75px #20473222;border-radius:32px;padding:clamp(24px,5vw,42px);width:min(460px,100%)}
header{display:flex;align-items:center;gap:12px;letter-spacing:2px;font-size:13px;font-weight:800;color:#276648}img{width:52px}
h1{line-height:1.15;font-size:clamp(28px,5vw,36px);letter-spacing:-1px;margin:24px 0 10px}p{margin:0 0 20px;color:#476456}
label{display:block;font-weight:650;margin-top:16px}input,button{display:block;width:100%;padding:15px;font:inherit;border-radius:15px;border:1px solid #b9d5c9;background:#ffffffc9;margin-top:6px}
button{background:linear-gradient(135deg,#38835e,#155338);color:white;font-weight:bold;cursor:pointer;margin-top:22px}a{color:#205b42;font-weight:650;display:block;text-align:center;margin-top:18px}
[role=status]{background:#fff5d8;padding:14px;border-radius:14px;color:#60441d}
.secondary{background:transparent;color:#205b42;border:1px solid #76a58e;margin-top:12px;padding:10px}
#code{text-align:center;font:700 26px monospace;letter-spacing:.25em}
small{display:block;margin-top:10px;color:#476456}
button:hover{filter:brightness(.94)}
</style></head>
<body><main>
<header><img src="logo.png.png" alt="">CSU STUDY TRACK</header>
<?php if ($step==='save'): ?>
<h1>Choose a new password</h1><p>Use at least 12 characters and no more than 72 bytes.</p>
<?php elseif ($step==='verify'): ?>
<h1>Check your email</h1><p>Enter the six-digit code here. Complete your reset within 10 minutes of requesting it.</p>
<?php else: ?>
<h1>Forgot your password?</h1><p>Enter your registered StudyTrack email to request a verification code.</p>
<?php endif; ?>
<?php if ($note): ?><p role="status"><?= htmlspecialchars($note,ENT_QUOTES,'UTF-8') ?></p><?php endif; ?>
<?php if ($enabled): ?>
<form method="post" action="forgot_password.php">
<input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['rp_csrf'],ENT_QUOTES,'UTF-8') ?>">
<input type="hidden" name="action" value="<?= $step ?>">
<?php if ($step==='verify'): ?>
<label>Verification code<input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" maxlength="6" required></label>
<?php elseif ($step==='save'): ?>
<label>New password<input type="password" name="new_password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
<label>Confirm password<input type="password" name="confirm" autocomplete="new-password" minlength="12" maxlength="72" required></label>
<?php else: ?>
<label>Email address<input type="email" name="email" autocomplete="email" maxlength="150" required></label>
<?php endif; ?>
<button><?= ['verify'=>'Verify code','send'=>'Send code','save'=>'Save new password'][$step] ?></button>
</form>
<?php if ($step!=='send'): ?>
<form method="post" action="forgot_password.php">
<input type="hidden" name="csrf" value="<?= $_SESSION['rp_csrf'] ?>">
<?php if ($step==='verify'): ?>
<small>You can request another code after 60 seconds.</small>
<button class="secondary" name="action" value="resend">Resend code</button>
<?php endif; ?>
<button class="secondary" name="action" value="restart">Start over</button>
</form>
<?php endif; endif; ?>
<a href="index.php">Back to login</a>
</main></body></html>
