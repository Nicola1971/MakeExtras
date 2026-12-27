<?php
/**
 * MakeExtrasExporter
 *
 * Reads the elements of the site (templates, TVs, chunks, snippets, plugins,
 * modules) and builds the .tpl files for the Evolution CMS installer
 * (install/assets/<type>/<name>.tpl).
 *
 * The docblock follows what parse_docblock() and instprocessor.php of the
 * Evolution 1.4.x installer expect:
 * - line 1 name, line 2 description (never empty)
 * - every value on a single line, no "*" + "/" inside the docblock
 * - "@internal @param value" lines keep the value "0" (lock_tv, shareparams...)
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
class MakeExtrasExporter
{
    const TYPES = array('templates', 'tvs', 'chunks', 'snippets', 'plugins', 'modules');

    /**
     * Output widgets of the TVs and their parameters, as in the TV form of
     * Evolution 1.4, 3.1 and 3.5 (getTVDisplayFormat() reads only these).
     */
    const TV_WIDGETS = array(
        'datagrid'      => array('cols', 'flds', 'cwidth', 'calign', 'ccolor', 'ctype', 'cpad', 'cspace', 'rowid', 'rgf', 'rgstyle', 'rgclass', 'rowsel', 'rhigh', 'psize', 'ploc', 'pclass', 'pstyle', 'head', 'foot', 'tblc', 'tbls', 'itmc', 'itms', 'aitmc', 'aitms', 'chdrc', 'chdrs', 'egmsg'),
        'richtext'      => array('w', 'h', 'edt'),
        'viewport'      => array('vpid', 'width', 'height', 'borsize', 'sbar', 'asize', 'aheight', 'awidth', 'stretch', 'class', 'style', 'attrib'),
        'custom_widget' => array('output'),
        'htmlentities'  => array(),
        'date'          => array('format', 'default'),
        'unixtime'      => array(),
        'delim'         => array('format'),
        'htmltag'       => array('tagname', 'tagid', 'class', 'style', 'attrib'),
        'hyperlink'     => array('text', 'title', 'class', 'style', 'target', 'attrib'),
        'image'         => array('alttext', 'hspace', 'vspace', 'borsize', 'align', 'name', 'class', 'id', 'style', 'attrib'),
        'string'        => array('format'),
    );

    /** @var object */
    private $modx;
    /** @var array */
    private $t;
    /** @var array|null */
    private $cats = null;
    /** @var string */
    private $installset;
    /** @var array */
    private $warnings = array();
    /** @var bool */
    private $useDefaults = false;
    /** @var bool */
    private $noTvTemplates = false;
    /** @var string[] names of the chunks in the archive */
    private $chunkNames = array();

    public function __construct($modx, $installset = 'base')
    {
        $this->modx = $modx;
        $this->installset = trim((string)$installset) !== '' ? trim((string)$installset) : 'base';
        $this->t = array(
            'cats'          => $modx->getFullTableName('categories'),
            'templates'     => $modx->getFullTableName('site_templates'),
            'tvs'           => $modx->getFullTableName('site_tmplvars'),
            'chunks'        => $modx->getFullTableName('site_htmlsnippets'),
            'snippets'      => $modx->getFullTableName('site_snippets'),
            'plugins'       => $modx->getFullTableName('site_plugins'),
            'modules'       => $modx->getFullTableName('site_modules'),
            'tv_ties'       => $modx->getFullTableName('site_tmplvar_templates'),
            'plugin_events' => $modx->getFullTableName('site_plugin_events'),
            'event_names'   => $modx->getFullTableName('system_eventnames'),
        );
    }

    /**
     * Properties: true = default values (extras to distribute), false = values of the site.
     */
    public function setUseDefaults($flag)
    {
        $this->useDefaults = (bool)$flag;
    }

    /**
     * TVs: true = no template assignments in the .tpl (the TVs are installed unassigned).
     */
    public function setNoTvTemplates($flag)
    {
        $this->noTvTemplates = (bool)$flag;
    }

    // ------------------------------------------------------------------ lists

    /**
     * @return array id => category name
     */
    public function categories()
    {
        if ($this->cats === null) {
            $this->cats = array();
            $rs = $this->modx->db->select('id, category', $this->t['cats'], '', 'category');
            while ($row = $this->modx->db->getRow($rs)) {
                $this->cats[(int)$row['id']] = (string)$row['category'];
            }
        }
        return $this->cats;
    }

    /**
     * Light list of all the elements for the selection page.
     *
     * @return array type => list of array(id, name, description, category, locked, disabled)
     */
    public function listElements()
    {
        $fields = array(
            'templates' => 'id, templatename AS name, description, category, locked, 0 AS disabled',
            'tvs'       => 'id, name, caption, description, category, locked, 0 AS disabled',
            'chunks'    => 'id, name, description, category, locked, disabled',
            'snippets'  => 'id, name, description, category, locked, disabled',
            'plugins'   => 'id, name, description, category, locked, disabled',
            'modules'   => 'id, name, description, category, locked, disabled',
        );
        $out = array();
        foreach (self::TYPES as $type) {
            $out[$type] = array();
            $rs = $this->modx->db->select($fields[$type], $this->t[$type], '', 'name');
            while ($row = $this->modx->db->getRow($rs)) {
                $out[$type][] = array(
                    'id'          => (int)$row['id'],
                    'name'        => (string)$row['name'],
                    'caption'     => isset($row['caption']) ? (string)$row['caption'] : '',
                    'description' => (string)$row['description'],
                    'category'    => (int)$row['category'],
                    'locked'      => (int)$row['locked'],
                    'disabled'    => (int)$row['disabled'],
                );
            }
        }
        return $out;
    }

    /**
     * Code and content of the selected elements, to find the files of assets/ they use.
     *
     * @param array $sel type => list of ids
     * @return string[]
     */
    public function sources(array $sel)
    {
        $cols = array(
            'templates' => array('content'),
            'tvs'       => array('elements', 'default_text', 'display_params'),
            'chunks'    => array('snippet'),
            'snippets'  => array('snippet', 'properties'),
            'plugins'   => array('plugincode', 'properties'),
            'modules'   => array('modulecode', 'properties'),
        );
        $out = array();
        foreach (self::TYPES as $type) {
            if (empty($sel[$type])) {
                continue;
            }
            $ids = $this->ids($sel[$type]);
            if (!count($ids)) {
                continue;
            }
            foreach ($this->fetch($type, $ids) as $row) {
                if ($type === 'tvs') {
                    $row['display_params'] = $this->widgetParams($row);
                }
                foreach ($cols[$type] as $col) {
                    if (isset($row[$col]) && $row[$col] !== '') {
                        $out[] = (string)$row[$col];
                    }
                }
            }
        }
        return $out;
    }

    // ------------------------------------------------------------------ build

    /**
     * @param array $sel type => list of ids
     * @return array files (zip path => content), summary (type => names), warnings (list of array(key, ph))
     */
    public function build(array $sel)
    {
        $this->warnings = array();
        $files = array();
        $summary = array();
        $used = array();

        // all the template names: TV assignments are written by name
        $templateNames = array();
        $rs = $this->modx->db->select('id, templatename', $this->t['templates']);
        while ($row = $this->modx->db->getRow($rs)) {
            $templateNames[(int)$row['id']] = (string)$row['templatename'];
        }
        $selectedTemplates = array();
        if (!empty($sel['templates'])) {
            foreach ($sel['templates'] as $id) {
                if (isset($templateNames[$id])) {
                    $selectedTemplates[$id] = $templateNames[$id];
                }
            }
        }

        $this->chunkNames = array();
        if (!empty($sel['chunks']) && count($ids = $this->ids($sel['chunks']))) {
            foreach ($this->fetch('chunks', $ids) as $row) {
                $this->chunkNames[] = (string)$row['name'];
            }
        }

        foreach (self::TYPES as $type) {
            if (empty($sel[$type])) {
                continue;
            }
            $ids = $this->ids($sel[$type]);
            if (!count($ids)) {
                continue;
            }
            $rows = $this->fetch($type, $ids);
            $extra = array();
            if ($type === 'tvs') {
                $extra = $this->tvAssignments($ids);
            } elseif ($type === 'plugins') {
                $extra = $this->pluginEvents($ids);
            }
            foreach ($rows as $row) {
                $id = (int)$row['id'];
                switch ($type) {
                    case 'templates':
                        $name = (string)$row['templatename'];
                        $content = $this->tplTemplate($row);
                        break;
                    case 'tvs':
                        $name = (string)$row['name'];
                        $content = $this->tplTv($row, isset($extra[$id]) ? $extra[$id] : array(), $templateNames, $selectedTemplates);
                        break;
                    case 'chunks':
                        $name = (string)$row['name'];
                        $content = $this->tplChunk($row);
                        break;
                    case 'snippets':
                        $name = (string)$row['name'];
                        $content = $this->tplSnippet($row);
                        break;
                    case 'plugins':
                        $name = (string)$row['name'];
                        $content = $this->tplPlugin($row, isset($extra[$id]) ? $extra[$id] : array());
                        break;
                    default:
                        $name = (string)$row['name'];
                        $content = $this->tplModule($row);
                }
                if ($content === null) {
                    continue;
                }
                $file = $this->fileName($type, $name, $id, $used);
                $files['install/assets/' . $type . '/' . $file] = $content;
                $summary[$type][] = $name;
            }
        }

        return array('files' => $files, 'summary' => $summary, 'warnings' => $this->warnings);
    }

    // ------------------------------------------------------------------ tpl builders

    private function tplTemplate(array $row)
    {
        $tags = array(
            array('category', 'template'),
            array('@internal @type', 'template'),
            array('@internal @modx_category', $this->categoryName($row['category'])),
            array('@internal @lock_template', (int)$row['locked'] ? '1' : '0'),
            array('@internal @installset', $this->installset),
        );
        return $this->docblock($row['templatename'], $row['description'], $tags) . (string)$row['content'];
    }

    private function tplTv(array $row, array $templateIds, array $templateNames, array $selectedTemplates)
    {
        $name = (string)$row['name'];
        $assign = array();
        $missing = array();
        if ($this->noTvTemplates) {
            $templateIds = array();
        }
        foreach ($templateIds as $tid) {
            if (!isset($templateNames[$tid])) {
                continue;
            }
            $assign[] = $templateNames[$tid];
            if (!isset($selectedTemplates[$tid])) {
                $missing[] = $templateNames[$tid];
            }
        }
        if (count($missing)) {
            $this->warn('warn_tv_templates', array('name' => $name, 'templates' => implode(', ', $missing)));
        }
        $row['display_params'] = $this->widgetParams($row);
        foreach (array('elements' => '@input_options', 'default_text' => '@input_default', 'display_params' => '@output_widget_params') as $col => $label) {
            if (preg_match('/[\r\n]/', (string)$row[$col])) {
                $this->warn('warn_multiline', array('type' => 'TV', 'name' => $name, 'field' => ltrim($label, '@')));
            }
        }
        $missing = array_diff($this->tvChunks($row), $this->chunkNames);
        if (count($missing)) {
            $this->warn('warn_tv_chunk', array('name' => $name, 'chunks' => implode(', ', $missing)));
        }
        $caption = trim((string)$row['caption']) !== '' ? $row['caption'] : $name;
        $tags = array(
            array('category', 'tv'),
            array('@internal @caption', $caption),
            array('@internal @input_type', $row['type']),
            array('@internal @input_options', $row['elements']),
            array('@internal @input_default', $row['default_text']),
            array('@internal @output_widget', $row['display']),
            array('@internal @output_widget_params', $row['display_params']),
            array('@internal @lock_tv', (int)$row['locked'] ? '1' : '0'),
            array('@internal @template_assignments', implode(',', $assign)),
            array('@internal @modx_category', $this->categoryName($row['category'])),
            array('@internal @installset', $this->installset),
        );
        return $this->docblock($name, $row['description'], $tags);
    }

    private function tplChunk(array $row)
    {
        if ((int)$row['disabled']) {
            $this->warn('warn_disabled_lost', array('type' => 'Chunk', 'name' => $row['name']));
        }
        $tags = array(
            array('category', 'chunk'),
            array('@internal @modx_category', $this->categoryName($row['category'])),
            array('@internal @overwrite', 'true'),
            array('@internal @installset', $this->installset),
        );
        return $this->docblock($row['name'], $row['description'], $tags) . (string)$row['snippet'];
    }

    private function tplSnippet(array $row)
    {
        list($code, $info) = $this->splitDocblock($this->phpCode($row['snippet']));
        if (trim($code) === '') {
            $this->warn('warn_empty_code', array('type' => 'Snippet', 'name' => $row['name']));
            return null;
        }
        if (stripos($code, '<?php') !== false) {
            $this->warn('warn_snippet_php', array('name' => $row['name']));
        }
        if ((int)$row['disabled']) {
            $this->warn('warn_disabled_lost', array('type' => 'Snippet', 'name' => $row['name']));
        }
        $this->checkProperties('Snippet', $row);
        $tags = array(
            array('category', 'snippet'),
            array('@internal @modx_category', $this->categoryName($row['category'])),
            array('@internal @properties', $this->legacyProperties($row['properties'])),
            array('@internal @installset', $this->installset),
        );
        return "//<?php\n" . $this->docblock($row['name'], $row['description'], $tags, $info) . $code;
    }

    private function tplPlugin(array $row, array $events)
    {
        list($code, $info) = $this->splitDocblock($this->phpCode($row['plugincode']));
        if (trim($code) === '') {
            $this->warn('warn_empty_code', array('type' => 'Plugin', 'name' => $row['name']));
            return null;
        }
        if (!count($events)) {
            $this->warn('warn_no_events', array('name' => $row['name']));
        }
        $this->checkProperties('Plugin', $row);
        $tags = array(
            array('category', 'plugin'),
            array('@internal @events', implode(',', $events)),
            array('@internal @modx_category', $this->categoryName($row['category'])),
            array('@internal @properties', $this->legacyProperties($row['properties'])),
            array('@internal @guid', $row['moduleguid']),
            array('@internal @disabled', (int)$row['disabled'] ? '1' : ''),
            array('@internal @installset', $this->installset),
        );
        return "//<?php\n" . $this->docblock($row['name'], $row['description'], $tags, $info) . $code;
    }

    private function tplModule(array $row)
    {
        list($code, $info) = $this->splitDocblock($this->phpCode($row['modulecode']));
        if (trim($code) === '') {
            $this->warn('warn_empty_code', array('type' => 'Module', 'name' => $row['name']));
            return null;
        }
        if ((int)$row['disabled']) {
            $this->warn('warn_disabled_lost', array('type' => 'Module', 'name' => $row['name']));
        }
        $this->checkProperties('Module', $row);
        $tags = array(
            array('category', 'module'),
            array('icon', isset($row['icon']) ? $row['icon'] : ''),
            array('@internal @modx_category', $this->categoryName($row['category'])),
            array('@internal @properties', $this->legacyProperties($row['properties'])),
            array('@internal @guid', $row['guid']),
            array('@internal @shareparams', (int)$row['enable_sharedparams'] ? '1' : '0'),
            array('@internal @installset', $this->installset),
        );
        return "//<?php\n" . $this->docblock($row['name'], $row['description'], $tags, $info) . $code;
    }

    // ------------------------------------------------------------------ helpers

    /**
     * @param string $name
     * @param string $description
     * @param array  $tags list of array(tag, value); empty values are skipped
     * @param array  $info tags of the original docblock (version, author...) added after @category
     * @return string
     */
    private function docblock($name, $description, array $tags, array $info = array())
    {
        // the installer saves "<strong>version</strong> description": back to @version + description
        $description = (string)$description;
        if (preg_match('#^\s*<strong>(.*?)</strong>\s*#is', $description, $m)) {
            $description = substr($description, strlen($m[0]));
            if (!isset($info['version']) && trim(strip_tags($m[1])) !== '') {
                $info = array('version' => trim(strip_tags($m[1]))) + $info;
            }
        }
        if (count($info)) {
            array_splice($tags, 1, 0, array_map(null, array_keys($info), array_values($info)));
        }
        $desc = $this->line($description);
        $out = "/**\n * " . $this->line($name) . "\n *\n * " . ($desc !== '' ? $desc : '-') . "\n *\n";
        foreach ($tags as $tag) {
            $value = $this->line($tag[1]);
            if ($value === '') {
                continue;
            }
            if (strpos($tag[0], '@internal ') === 0) {
                $out .= ' * @internal    ' . substr($tag[0], 10) . ' ' . $value . "\n";
            } else {
                $out .= ' * @' . str_pad($tag[0] . ' ', 12) . $value . "\n";
            }
        }
        return $out . " */\n";
    }

    /**
     * A docblock value: one line, without the comment terminator.
     */
    private function line($value)
    {
        $value = preg_replace('/\s*[\r\n]+\s*/', ' ', (string)$value);
        $value = str_replace(array("\t", '*/'), array(' ', '* /'), $value);
        return trim($value);
    }

    /**
     * Code installed from a .tpl keeps the installer docblock: it is removed
     * (so it is not added again at every export) and its descriptive tags
     * (version, author, license...) are kept for the new docblock.
     *
     * @return array code, tags
     */
    private function splitDocblock($code)
    {
        $info = array();
        if (!preg_match('#^\s*/\*\*(.*?)\*/[ \t]*\r?\n?#s', $code, $m) || !preg_match('/^\s*\*\s*@(category|internal)\b/m', $m[1])) {
            return array($code, $info);
        }
        $keep = array('version', 'author', 'license', 'documentation', 'reportissues', 'link', 'lastupdate');
        foreach (preg_split('/\r?\n/', $m[1]) as $line) {
            if (preg_match('/^\s*\*\s*@([a-z_]+)\s+(.+)$/i', $line, $t) && in_array(strtolower($t[1]), $keep, true)) {
                $info[strtolower($t[1])] = trim($t[2]);
            }
        }
        return array(substr($code, strlen($m[0])), $info);
    }

    /**
     * PHP code as stored by Evolution (without the opening tag).
     */
    private function phpCode($code)
    {
        $code = (string)$code;
        return preg_replace('/^\s*<\?php\b\s*/i', '', $code, 1);
    }

    /**
     * Evolution 1.4 saves the properties as JSON: in the .tpl they are written
     * in the classic format "&key=Label;type;value" (list types:
     * "&key=Label;type;options;value"), as in the extras written by hand.
     * The JSON is kept when the classic format cannot hold the values
     * (characters & ; or line breaks).
     */
    private function legacyProperties($props)
    {
        $props = trim((string)$props);
        if ($props === '' || $props === '{}') {
            return '';
        }
        $json = json_decode($props, true);
        if (!is_array($json) || $props[0] !== '{') {
            return $props; // already in the classic format
        }
        if ($this->useDefaults) {
            foreach ($json as $key => $row) {
                if (is_array($row) && isset($row[0]) && is_array($row[0]) && array_key_exists('default', $row[0])) {
                    $json[$key][0]['value'] = $row[0]['default'];
                }
            }
            $props = json_encode($json, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        $listTypes = array('list', 'list-multi', 'checkbox', 'radio');
        $parts = array();
        foreach ($json as $key => $row) {
            $key = (string)$key;
            if (is_array($row) && isset($row[0]) && is_array($row[0])) {
                $row = $row[0];
            }
            if (!is_array($row)) {
                $row = array('value' => $row);
            }
            $type = isset($row['type']) && (string)$row['type'] !== '' ? (string)$row['type'] : 'text';
            $label = isset($row['label']) && (string)$row['label'] !== '' ? (string)$row['label'] : $key;
            $value = isset($row['value']) ? $row['value'] : (isset($row['default']) ? $row['default'] : '');
            $options = isset($row['options']) ? $row['options'] : '';
            $value = is_array($value) ? implode(',', $value) : (string)$value;
            $options = is_array($options) ? implode(',', $options) : (string)$options;
            foreach (array($key, $label, $type, $value, $options) as $v) {
                if (preg_match('/[&;\r\n]/', $v)) {
                    return $props;
                }
            }
            if ($key === '' || preg_match('/[=\s]/', $key)) {
                return $props;
            }
            $parts[] = '&' . $key . '=' . $label . ';' . $type . ';'
                . (in_array($type, $listTypes, true) ? $options . ';' . $value : $value);
        }
        return implode(' ', $parts);
    }

    /**
     * Parameters of the output widget of a TV. The TV form keeps in the field
     * the parameters of the widgets chosen before, also when no widget is left
     * and they are not shown any more: only the ones of the current widget are
     * exported. Text that is not a widget parameter is reported.
     */
    private function widgetParams(array $row)
    {
        $params = trim((string)$row['display_params']);
        $widget = (string)$row['display'];
        if ($widget !== '' && !isset(self::TV_WIDGETS[$widget])) {
            $this->warn('warn_tv_widget', array('name' => $row['name'], 'widget' => $widget));
            return $params;
        }
        $keys = $widget !== '' ? self::TV_WIDGETS[$widget] : array();
        $known = call_user_func_array('array_merge', array_values(self::TV_WIDGETS));
        $keep = array();
        $unknown = array();
        foreach (explode('&', $params) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            // same rule as getTVDisplayFormat(): name=value, any other "=" is written %3D
            $pair = explode('=', $part);
            if (count($pair) === 2 && in_array($pair[0], $keys, true)) {
                $keep[] = '&' . $part;
            } elseif (count($pair) !== 2 || !in_array($pair[0], $known, true)) {
                $unknown[] = '&' . $part;
            }
        }
        if (count($unknown)) {
            $text = $this->line(implode('', $unknown));
            $short = mb_substr($text, 0, 80, 'UTF-8');
            $this->warn('warn_tv_widget_params', array('name' => $row['name'], 'text' => $short . ($short !== $text ? '...' : '')));
        }
        return implode('', $keep);
    }

    /**
     * Chunks a TV reads with the @CHUNK binding: options, default value and
     * output of the Custom Widget.
     *
     * @return string[]
     */
    private function tvChunks(array $row)
    {
        $values = array((string)$row['elements'], (string)$row['default_text']);
        if ($row['display'] === 'custom_widget' && preg_match('/&output=([^&]*)/', (string)$row['display_params'], $m)) {
            $values[] = str_replace(array('%3D', '%26'), array('=', '&'), $m[1]);
        }
        $names = array();
        foreach ($values as $value) {
            if (strpos($value, '@CHUNK') === 0 && trim(substr($value, 6)) !== '') {
                $names[] = trim(substr($value, 6));
            }
        }
        return array_unique($names);
    }

    private function checkProperties($type, array $row)
    {
        if (preg_match('/[\r\n]/', (string)$row['properties'])) {
            $this->warn('warn_multiline', array('type' => $type, 'name' => $row['name'], 'field' => 'properties'));
        }
    }

    private function categoryName($id)
    {
        $cats = $this->categories();
        $id = (int)$id;
        return isset($cats[$id]) ? $cats[$id] : '';
    }

    private function ids(array $list)
    {
        $ids = array();
        foreach ($list as $id) {
            $id = (int)$id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        return array_values($ids);
    }

    private function fetch($type, array $ids)
    {
        $order = ($type === 'templates') ? 'templatename' : 'name';
        $rs = $this->modx->db->select('*', $this->t[$type], 'id IN (' . implode(',', $ids) . ')', $order);
        $rows = array();
        while ($row = $this->modx->db->getRow($rs)) {
            $rows[] = $row;
        }
        return $rows;
    }

    /**
     * @return array tv id => list of template ids
     */
    private function tvAssignments(array $ids)
    {
        $out = array();
        $rs = $this->modx->db->select('tmplvarid, templateid', $this->t['tv_ties'], 'tmplvarid IN (' . implode(',', $ids) . ')', 'tmplvarid, templateid');
        while ($row = $this->modx->db->getRow($rs)) {
            $out[(int)$row['tmplvarid']][] = (int)$row['templateid'];
        }
        return $out;
    }

    /**
     * @return array plugin id => list of event names (by priority)
     */
    private function pluginEvents(array $ids)
    {
        $out = array();
        $rs = $this->modx->db->query(
            'SELECT pe.pluginid, en.name FROM ' . $this->t['plugin_events'] . ' pe'
            . ' INNER JOIN ' . $this->t['event_names'] . ' en ON en.id = pe.evtid'
            . ' WHERE pe.pluginid IN (' . implode(',', $ids) . ')'
            . ' ORDER BY pe.pluginid, pe.priority, en.name'
        );
        while ($row = $this->modx->db->getRow($rs)) {
            $pid = (int)$row['pluginid'];
            if (!isset($out[$pid]) || !in_array($row['name'], $out[$pid], true)) {
                $out[$pid][] = (string)$row['name'];
            }
        }
        return $out;
    }

    /**
     * File name inside install/assets/<type>/, unique per type also on
     * case-insensitive file systems.
     */
    private function fileName($type, $name, $id, array &$used)
    {
        $base = preg_replace('#[^a-zA-Z0-9_\-\s\.]#', '', (string)$name);
        $base = trim(preg_replace('/\s+/', ' ', $base), " .");
        if ($base === '') {
            $base = rtrim($type, 's') . '-' . $id;
        }
        $key = $type . '/' . strtolower($base);
        if (isset($used[$key])) {
            $base .= '-' . $id;
            $key = $type . '/' . strtolower($base);
        }
        $used[$key] = true;
        return $base . '.tpl';
    }

    private function warn($key, array $ph)
    {
        $this->warnings[] = array($key, $ph);
    }
}
