<?php
namespace GU\XlsxGenerator;

require_once __DIR__ . '/XlsxFiller.php';

class XlsxGenerator extends \ExternalModules\AbstractExternalModule
{
    /** Rights row for the current user in this project, or null. */
    public function currentUserRights(): ?array
    {
        if (!defined('USERID')) return null;
        $all = \REDCap::getUserRights(USERID);
        return $all[USERID] ?? null;
    }

    /** True if the user may export data from at least one instrument. */
    public function userCanExport(array $rights): bool
    {
        if (array_key_exists('data_export_instruments', $rights)) {          // REDCap 13+
            return (bool) preg_match('/\[[^,\]]+,[1-3]\]/', (string) $rights['data_export_instruments']);
        }
        return isset($rights['data_export_tool']) && (string) $rights['data_export_tool'] !== '0';
    }

    /** Record IDs the user can see (respects Data Access Groups). */
    public function recordIds(?string $groupId): array
    {
        $idField = \REDCap::getRecordIdField();
        $data = \REDCap::getData([
            'project_id' => $this->getProjectId(), 'return_format' => 'array',
            'fields' => [$idField], 'groups' => $groupId ? [$groupId] : null,
        ]);
        return array_map('strval', array_keys($data));
    }

    /**
     * One record's values as field => text. Choice fields use labels; checked
     * checkbox options are joined with ", ". Assumes a classic (non-longitudinal)
     * project: in a longitudinal project, the first non-empty value wins.
     */
    public function recordValues(string $record, ?string $groupId): array
    {
        $json = \REDCap::getData([
            'project_id' => $this->getProjectId(), 'return_format' => 'json',
            'records' => [$record], 'groups' => $groupId ? [$groupId] : null,
            'exportAsLabels' => true, 'exportCheckboxLabel' => true,
        ]);
        $rows = json_decode($json, true) ?: [];
        $values = [];
        $checked = [];
        foreach ($rows as $row) {
            foreach ($row as $key => $val) {
                $val = (string) $val;
                if (preg_match('/^(.+)___[^_].*$/', $key, $m)) {             // checkbox column
                    if ($val !== '' && $val !== 'Unchecked') $checked[$m[1]][$val] = true;
                    continue;
                }
                if (!isset($values[$key]) || $values[$key] === '') $values[$key] = $val;
            }
        }
        foreach ($checked as $field => $labels) $values[$field] = implode(', ', array_keys($labels));
        return $values;
    }

    /** Path to a temp copy of the uploaded template, or null. */
    public function templatePath(): ?string
    {
        $edocId = $this->getProjectSetting('xlsx_template');
        if (!$edocId) return null;
        $path = \Files::copyEdocToTemp($edocId, false, true);
        return $path ?: null;
    }
}
