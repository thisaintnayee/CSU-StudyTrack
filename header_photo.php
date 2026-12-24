<?php
// Include once immediately before </head> in a signed-in StudyTrack page.
if (empty($_SESSION['user_id'])) return;
if (!headers_sent()) header('Cache-Control: private, no-store');
(static function ($db, $uid) {
    $state = 'no-connection';
    $photo = '';
    if ($db) {
        try {
            $stmt = $db->prepare('SELECT photo FROM studytrack_avatars WHERE user_id = ? LIMIT 1');
            if (!$stmt || !$stmt->bind_param('i', $uid) || !$stmt->execute() || !$stmt->bind_result($bytes)) {
                throw new RuntimeException('Photo query failed');
            }
            $found = $stmt->fetch();
            $stmt->close();
            $state = 'no-photo';
            if ($found && is_string($bytes) && $bytes !== '') {
                $photo = base64_encode($bytes);
                $state = 'ready';
            }
        } catch (Throwable $e) {
            $state = 'query-error';
            error_log('StudyTrack header photo query error ' . $e->getCode());
        }
    }
?>
<!-- StudyTrack header: <?= $state ?> -->
<style id="studytrack-header-photo">
:is(#st-header,.topbar) button.profile-button {
    display:inline-flex!important; align-items:center!important; justify-content:center!important;
    box-sizing:border-box!important; height:48px!important; min-height:48px!important; max-height:48px!important;
    min-width:0!important; width:auto!important; padding:0 14px 0 7px!important; gap:10px!important;
    border:1px solid #ffffffda!important; border-radius:999px!important;
    background:rgba(255,255,255,.8)!important; color:#193e30!important;
    font:700 14px/1.2 "Segoe UI",sans-serif!important; cursor:pointer;
}
:is(#st-header,.topbar) .profile-button > span:first-child {
    display:inline-grid!important; place-items:center!important; box-sizing:border-box!important;
    flex:0 0 32px!important; height:32px!important; width:32px!important;
    min-height:32px!important; min-width:32px!important; max-height:32px!important; max-width:32px!important;
    margin:0!important; padding:0!important; border:none!important; border-radius:50%!important;
    font:700 15px/1 "Segoe UI",sans-serif!important;
}
:is(#st-header,.topbar) .profile-button > span:nth-child(2) {
    font:inherit!important; white-space:nowrap; max-width:min(190px,25vw);
    text-overflow:ellipsis; overflow:hidden;
}
:is(#st-header,.topbar) .profile-button > i {font-size:12px!important}
@media(max-width:650px) {
    :is(#st-header,.topbar) .profile-button > span:nth-child(2){display:none!important}
}
<?php if ($photo !== ''): ?>
:is(#st-header,.topbar) :is(.profile-button > span:first-child,.profile-dropdown .profile-avatar) {
    position:relative!important; overflow:hidden!important; border-radius:50%!important;
    color:transparent!important; text-shadow:none!important;
}
:is(#st-header,.topbar) :is(.profile-button > span:first-child,.profile-dropdown .profile-avatar)::after {
    content:""!important; display:block!important; position:absolute!important;
    inset:0!important; width:100%!important; height:100%!important; border-radius:50%!important;
    background:center center / cover no-repeat url("data:image/jpeg;base64,<?= $photo ?>")!important;
    z-index:5!important; pointer-events:none!important; opacity:1!important; transform:none!important;
}
<?php endif; ?>
</style>
<?php
})($conn ?? null, (int) $_SESSION['user_id']);
