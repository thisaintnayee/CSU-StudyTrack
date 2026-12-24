<aside class="sidebar dark">
    <div class="brand">
        <img src="logo.png.png" alt="CSU Logo">
        <div>
            <h3>CSU</h3>
            <small>STUDY TRACK</small>
        </div>
    </div>

    <?php require __DIR__ . '/navigation.php'; ?>

    <?php
    $weeklyGoalPath = __DIR__ . '/weekly_goal.php';
    try {
        if (!is_readable($weeklyGoalPath)) {
            throw new RuntimeException('Missing weekly goal');
        }
        include $weeklyGoalPath;
    } catch (Throwable $exception) {
        error_log('StudyTrack weekly goal unavailable: ' . $exception->getCode());
        echo '<div class="weekly-goal"><p>Weekly progress is unavailable.</p>';
        echo '<a href="logout.php">Log out</a></div>';
    }
    ?>
</aside>

<?php
// My Profile already handles live photo changes. For other pages, load only
// the signed-in student's JPEG, even if the external editor script is absent.
$stPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$stPhoto = '';
if ($stPage !== 'profile.php' && !empty($_SESSION['user_id'])) {
    try {
        $stPhoto = (static function ($db, $uid) {
            if (!$db) return '';
            $q = $db->prepare('SELECT photo FROM studytrack_avatars WHERE user_id = ? LIMIT 1');
            if (!$q) return '';
            $q->bind_param('i', $uid);
            $q->execute();
            $q->bind_result($jpeg);
            $found = $q->fetch();
            $q->close();
            return $found && is_string($jpeg) && substr($jpeg, 0, 2) === "\xff\xd8"
                ? base64_encode($jpeg) : '';
        })($conn ?? null, (int) $_SESSION['user_id']);
    } catch (Throwable $stError) {
        error_log('StudyTrack header photo unavailable: ' . $stError->getCode());
    }
}
?>
<style id="studytrack-compact-header">
body .topbar button.profile-button {
    display:inline-flex!important;
    align-items:center!important;
    justify-content:center!important;
    box-sizing:border-box!important;
    height:52px!important;
    min-height:52px!important;
    width:auto!important;
    min-width:0!important;
    padding:0 15px 0 9px!important;
    gap:10px!important;
    border-radius:999px!important;
    border:1px solid rgba(255,255,255,.85)!important;
    background:rgba(255,255,255,.78)!important;
    color:#193e30!important;
    font:700 15px/1.25 "Segoe UI",sans-serif!important;
    cursor:pointer;
}
body .topbar button.profile-button:hover {background:rgba(255,255,255,.94)!important}
body .topbar button.profile-button > :is(.avatar,.profile-avatar,.st-small,span:first-child) {
    display:inline-grid!important; place-items:center!important;
    box-sizing:border-box!important; position:relative!important;
    width:36px!important; min-width:36px!important; max-width:36px!important;
    height:36px!important; min-height:36px!important; max-height:36px!important;
    flex:0 0 36px!important; padding:0!important; margin:0!important;
    border:0!important; border-radius:50%!important; overflow:hidden!important;
    font:800 16px/1 "Segoe UI",sans-serif!important;
    background:linear-gradient(135deg,#e9fff4,#abd6c0)!important;
    color:#183f32!important;
}
body .topbar button.profile-button > span:nth-child(2) {
    font:inherit!important; white-space:nowrap; overflow:hidden;
    text-overflow:ellipsis; max-width:min(190px,24vw);
}
body .topbar button.profile-button > i {font-size:13px!important}
@media(max-width:650px){
    body .topbar button.profile-button {height:46px!important;min-height:46px!important;gap:7px!important;padding:0 10px 0 6px!important}
    body .topbar button.profile-button > span:nth-child(2){display:none!important}
}
<?php if ($stPhoto !== ''): ?>
body .topbar button.profile-button > :is(.avatar,.profile-avatar,.st-small,span:first-child),
body .profile-dropdown .profile-avatar, body .edit-account-avatar {
    background-image:url("data:image/jpeg;base64,<?= $stPhoto ?>")!important;
    background-position:center!important; background-size:cover!important;
    background-repeat:no-repeat!important; border-radius:50%!important;
    color:transparent!important; text-shadow:none!important;
}
<?php endif; ?>
</style>
<?php if ($stPage !== 'profile.php'): ?>
<script>
(() => {
  const applyPhoto = async () => {
    const button=document.querySelector('.topbar .profile-button');
    if(button && !button.getAttribute('aria-label')){
      button.setAttribute('aria-label','Account menu, '+(button.querySelector('span:nth-child(2)')?.textContent.trim()||'student'));
    }
    const nodes=document.querySelectorAll('.topbar .profile-button > span:first-child,.profile-dropdown .profile-avatar,.edit-account-avatar');
    if(!nodes.length)return;
    // The inline style handles normal page loads. Refresh when restored from browser history.
    async function refresh(){
      try{
        const r=await fetch('avatar.php',{cache:'no-store',credentials:'same-origin'});
        if(!r.ok)return;
        const data=await r.json();
        if(!Object.hasOwn(data,'photo'))return;
        for(const node of nodes){
          node.style.setProperty('background-image',data.photo?'url("data:image/jpeg;base64,'+data.photo+'")':'linear-gradient(135deg,#e9fff4,#abd6c0)','important');
          node.style.setProperty('background-position','center','important');
          node.style.setProperty('background-size','cover','important');
          node.style.setProperty('color',data.photo?'transparent':'#183f32','important');
        }
      }catch(e){ /* Keep the initial or the server-rendered photo. */ }
    }
    if(!<?= $stPhoto !== '' ? 'true' : 'false' ?>) refresh();
    window.addEventListener('pageshow',e=>{if(e.persisted)refresh()});
  };
  document.addEventListener('DOMContentLoaded',applyPhoto,{once:true});
})();
</script>
<?php if ($stPage === 'edit_profile.php'): ?>
<script src="avatar.js?v=2" defer></script>
<?php endif; ?>
<?php endif; ?>
