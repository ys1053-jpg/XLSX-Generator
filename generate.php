<?php
/** @var \GU\XlsxGenerator\XlsxGenerator $module */
use GU\XlsxGenerator\XlsxFiller;

$rights = $module->currentUserRights();
if (!$rights || !$module->userCanExport($rights)) {
    http_response_code(403);
    exit('You need data export rights in this project to generate an Excel file.');
}
$groupId = !empty($rights['group_id']) ? (string) $rights['group_id'] : null;
$allowed = $module->recordIds($groupId);
$record = isset($_GET['record']) ? (string) $_GET['record'] : '';

if ($record === '') {
    // No record chosen yet: list the records this user may see.
    require_once APP_PATH_DOCROOT . 'ProjectGeneral/header.php';
    echo '<h4><i class="fas fa-file-excel"></i> Generate Excel</h4>';
    if (!$module->getProjectSetting('xlsx_template')) {
        echo '<p class="red">No template uploaded yet. Upload one under External Modules &gt; Excel Generator &gt; Configure.</p>';
    } elseif (!$allowed) {
        echo '<p>No records available.</p>';
    } else {
        echo '<p>Choose a record:</p><ul>';
        foreach ($allowed as $id) {
            $url = $module->getUrl('generate.php') . '&record=' . rawurlencode($id);
            echo '<li><a href="' . htmlspecialchars($url, ENT_QUOTES) . '">' . htmlspecialchars($id) . '</a></li>';
        }
        echo '</ul>';
    }
    require_once APP_PATH_DOCROOT . 'ProjectGeneral/footer.php';
    exit;
}

if (!in_array($record, $allowed, true)) {
    http_response_code(404);
    exit('Record not found or not accessible.');
}
$template = $module->templatePath();
if (!$template) exit('No template uploaded for this project.');

$out = tempnam(sys_get_temp_dir(), 'xlsx');
try {
    XlsxFiller::fill($template, $module->recordValues($record, $groupId), $out);
} catch (\Throwable $e) {
    @unlink($out); @unlink($template);
    exit('Could not generate the Excel file: ' . htmlspecialchars($e->getMessage()));
}
$module->log('Excel file generated', ['record' => $record]);

$filename = 'record_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $record) . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($out));
readfile($out);
@unlink($out); @unlink($template);
exit;
