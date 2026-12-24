<?php
// Standalone StudyTrack page. No configuration or schema changes.
ini_set('display_errors','0');
session_start();
header('Cache-Control: private, no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
$uid=(int)($_SESSION['user_id']??0);
if($uid<1){header('Location: index.php');exit;}
function esc($x){return htmlspecialchars((string)$x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function runQuery($db,$sql,...$args){
    $s=$db->prepare($sql);
    if($args) $s->bind_param(str_repeat('i',count($args)),...$args);
    $s->execute();
    return $s;
}
function records($db,$sql,...$args){
    return runQuery($db,$sql,...$args)->get_result()->fetch_all(MYSQLI_ASSOC);
}
function goBack($kind,$msg){
    $_SESSION['manage_note']=$msg;
    header('Location: manage_study.php?view='.$kind,true,303);exit;
}
function removeItem($db,$uid,$task,$id,$expected){
    $db->begin_transaction();
    try{
        if($task){
            $r=records($db,'SELECT task_title AS label,status,deadline FROM tasks WHERE task_id=? AND user_id=? FOR UPDATE',$id,$uid);
            if(count($r)!==1 || $r[0]!==$expected) throw new DomainException('This task has changed. Review it again.');
            $deleted=runQuery($db,'DELETE FROM tasks WHERE task_id=? AND user_id=?',$id,$uid);
            $message='Task deleted.';
        }else{
            $r=records($db,'SELECT subject_name AS label FROM subjects WHERE subject_id=? AND user_id=? FOR UPDATE',$id,$uid);
            if(count($r)!==1 || $r[0]!==$expected['subject']) throw new DomainException('This subject has changed. Review it again.');
            $links=records($db,'SELECT task_id,user_id,task_title FROM tasks WHERE subject_id=? ORDER BY task_id FOR UPDATE',$id);
            foreach($links as $link) if((int)$link['user_id']!==$uid) throw new DomainException('This subject cannot be removed safely.');
            if($links!==$expected['links']) throw new DomainException('The task list changed. Review the subject again.');
            if($links){
                $removed=runQuery($db,'DELETE FROM tasks WHERE subject_id=? AND user_id=?',$id,$uid);
                if($removed->affected_rows!==count($links)) throw new RuntimeException();
            }
            $deleted=runQuery($db,'DELETE FROM subjects WHERE subject_id=? AND user_id=? AND NOT EXISTS (SELECT 1 FROM tasks WHERE subject_id=?)',$id,$uid,$id);
            $message=$links?'Subject and linked tasks deleted.':'Empty subject deleted.';
        }
        if($deleted->affected_rows!==1) throw new RuntimeException();
        $db->commit();
        return $message;
    }catch(Throwable $e){$db->rollback();throw $e;}
}
$task=($_GET['view']??'')==='tasks';
$kind=$task?'tasks':'subjects';
$noun=$task?'task':'subject';
$note=$_SESSION['manage_note']??'';
unset($_SESSION['manage_note']);
$items=[];$error='';
try{
    require __DIR__.'/config/database.php';
    mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
    if($_SERVER['REQUEST_METHOD']==='POST'){
        $list=$_SESSION['direct_delete'][$kind]??[];
        $key=$_POST['confirm']??null;
        $pending=is_string($key)?($list[$key]??null):null;
        if(!$pending || $pending['expires']<time() || $pending['uid']!==$uid)
            goBack($kind,'Confirmation expired. Please choose the item again.');
        unset($_SESSION['direct_delete'][$kind]);
        goBack($kind,removeItem($conn,$uid,$task,$pending['id'],$pending['expected']));
    }
    $items=$task?records($conn,'SELECT t.task_id AS id,t.task_title AS label,t.status,t.deadline,s.subject_name FROM tasks t LEFT JOIN subjects s ON s.subject_id=t.subject_id AND s.user_id=t.user_id WHERE t.user_id=? ORDER BY t.deadline,t.task_id',$uid):
        records($conn,'SELECT subject_id AS id,subject_name AS label FROM subjects WHERE user_id=? ORDER BY subject_name,subject_id',$uid);
    $grouped=[];
    if(!$task){
        foreach(records($conn,'SELECT subject_id,task_id,user_id,task_title FROM tasks WHERE user_id=? ORDER BY task_id',$uid) as $t){
            $sid=$t['subject_id'];
            unset($t['subject_id']);
            $grouped[$sid][]=$t;
        }
    }
    $_SESSION['direct_delete'][$kind]=[];
    foreach($items as $i=>$row){
        $id=(int)$row['id'];
        $expected=$task?array_intersect_key($row,array_flip(['label','status','deadline'])):
            ['subject'=>['label'=>$row['label']],'links'=>$grouped[$id]??[]];
        $nonce=bin2hex(random_bytes(32));
        $items[$i]['nonce']=$nonce;
        $_SESSION['direct_delete'][$kind][$nonce]=compact('uid','id','expected')+['expires'=>time()+600];
    }
}catch(DomainException $e){goBack($kind,$e->getMessage());}
catch(Throwable $e){
    error_log('StudyTrack manage error '.(int)$e->getCode());
    $error='Could not complete the request. Return to the list and check for linked records.';
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manage <?= $kind ?> | CSU StudyTrack</title>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;padding:clamp(24px,7vh,72px) 12px;font:14px/1.45 "Segoe UI",system-ui,sans-serif;color:#163d30;background:radial-gradient(ellipse at top right,#fff0bc,transparent 68%),linear-gradient(135deg,#b6e0cf,#eef8ef 54%,#b4e2d3);background-attachment:fixed}
main{max-width:500px;margin:auto;padding:18px 22px 10px;background:#ffffffdb;border:1px solid white;border-radius:18px;box-shadow:0 10px 36px #17412b12;overflow-wrap:anywhere}
header,summary,em,h1{display:flex;align-items:center;gap:8px}
header,summary{justify-content:space-between}
header{flex-wrap:wrap;font-size:12px}
strong{font-size:10px;letter-spacing:1.5px;color:#28654f}
a{color:#205f48;text-decoration:none;font-weight:600;padding:4px 0}
a:hover{text-decoration:underline}
h1{font-size:21px;letter-spacing:-.6px;margin:12px 0 3px;line-height:1.3}
h1 span{color:#28634e;font-size:12px;background:#e2f2e9;border-radius:16px;padding:2px 8px;letter-spacing:0}
p{margin:0 0 16px;color:#52665f;font-size:13px}
.row{border-top:1px solid #184a311a}
summary{cursor:pointer;list-style:none;padding:10px 0;min-height:54px}
summary::-webkit-details-marker{display:none}
summary span{min-width:0}
b{font-weight:650}
small{display:block;color:#556b62;font-size:12px}
em,button{font:600 13px/1.4 "Segoe UI",system-ui,sans-serif;border-radius:8px;min-height:34px}
em{color:#a2323c;padding:6px 9px;gap:5px;flex-shrink:0}
summary:hover em{background:#fcecec}
details:not([open]) .cancel,details[open] .delete,details[open] svg{display:none}
details[open] em{background:#e8f1ec;color:#224936}
form{margin:0 0 12px;padding:12px;background:#fff4ef;border-radius:10px;color:#742932}
form p{margin:0;color:inherit}
ul{margin:6px 0 0;padding-left:18px;max-height:110px;overflow:auto;font-size:13px}
button{margin-top:10px;padding:7px 12px;border:none;background:#a32f38;color:white;cursor:pointer}
button:hover{background:#822327}
:focus-visible{outline:2px solid #217052;outline-offset:2px}
.notice{background:#fff3ce;color:#684a1f;border-radius:9px;padding:10px}
@media(max-width:420px){main{padding:14px 15px 8px}h1{font-size:20px}button{min-height:42px}}
</style></head><body><main>
<header><strong>CSU STUDY TRACK</strong><a href="<?= $kind ?>.php">← Back</a></header>
<?php if($error): ?><p class="notice" role="alert"><?= esc($error) ?></p><a href="?view=<?= $kind ?>">Return to list</a>
<?php else: ?>
<h1>Manage <?= $kind ?> <span><?= count($items) ?></span></h1>
<p><?= $task?'Deleting a task may change your progress.':'Deleting a subject removes all its tasks, including completed ones.' ?></p>
<?php if($note): ?><p role="status" class="notice"><?= esc($note) ?></p><?php endif; ?>
<?php if(!$items): ?><p>No <?= $kind ?> to manage yet.</p><?php endif; ?>
<?php foreach($items as $row):
$links=$task?[]:($grouped[$row['id']]??[]);
$count=count($links);
$quantity=$count.($count===1?' task':' tasks'); ?>
<div class="row"><details name="manage">
<summary><span><b><?= esc($row['label']) ?></b><small><?= $task?esc(implode(' · ',array_filter([$row['subject_name'],$row['status'],$row['deadline']]))):$quantity ?></small></span><em><svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"/></svg><span class="delete">Delete</span><span class="cancel">Cancel</span></em></summary>
<form method="post" action="manage_study.php?view=<?= $kind ?>">
<p>Permanently delete <?= $noun ?> <b>“<?= esc($row['label']) ?>”</b><?= $count?' and '.$quantity:'' ?>? This cannot be undone.</p>
<?php if($links): ?><ul><?php foreach($links as $t): ?><li><?= esc($t['task_title']) ?></li><?php endforeach; ?></ul><?php endif; ?>
<button type="submit" name="confirm" value="<?= esc($row['nonce']) ?>">Delete <?= $noun ?><?= $count?' and '.$quantity:'' ?></button>
</form></details></div>
<?php endforeach; endif; ?>
</main></body></html>
