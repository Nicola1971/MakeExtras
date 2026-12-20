<?php
/**
 * MakeExtras - files of assets/ to add to the archive
 *
 * Lists the folders of assets/ for the selection tree, finds the folders used
 * by the code of the elements and collects the files to put in the .zip.
 * Every path is relative to the site root and starts with "assets/".
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the EVO Content Manager instead of accessing this file directly.');
}

class MakeExtrasAssets
{
    /** files of an archive: more are refused */
    const MAX_FILES = 5000;

    /** first level folders never proposed by the detection: shared code or content of the site */
    const NOT_DETECTED = array('cache', 'lib', 'js', 'images', 'files', 'media', 'flash', 'docs', 'export', 'import', 'backup', 'site');

    /** never listed or added */
    const SKIP_NAMES = array('.git', '.svn', '.hg', '.idea', '.vscode', 'node_modules', '.DS_Store', 'Thumbs.db', 'desktop.ini');

    /** @var string site root, with the final slash */
    private $base;
    /** @var string[] real paths (final slash) that are never listed or added */
    private $excluded = array();

    /**
     * @param string   $base     site root
     * @param string[] $excluded absolute folders to leave out (the archives folder)
     */
    public function __construct($base, array $excluded = array())
    {
        $this->base = rtrim(str_replace('\\', '/', $base), '/') . '/';
        $excluded[] = $this->base . 'assets/cache/';
        foreach ($excluded as $dir) {
            $real = realpath($dir);
            if ($real !== false) {
                $this->excluded[] = rtrim(str_replace('\\', '/', $real), '/') . '/';
            }
        }
    }

    /**
     * A path typed or sent by the page: "assets/..." inside the site, or false.
     *
     * @return string|false clean relative path (no final slash)
     */
    public function clean($path)
    {
        $path = trim(str_replace('\\', '/', (string)$path), '/ ');
        if ($path === '' || preg_match('#(^|/)\.\.?(/|$)#', $path) || preg_match('/[\x00-\x1f]/', $path)) {
            return false;
        }
        $path = preg_replace('#/+#', '/', $path);
        if ($path !== 'assets' && strpos($path, 'assets/') !== 0) {
            return false;
        }
        $real = realpath($this->base . $path);
        if ($real === false) {
            return false;
        }
        $real = str_replace('\\', '/', $real) . (is_dir($real) ? '/' : '');
        $realAssets = realpath($this->base . 'assets');
        if ($realAssets === false || strpos($real, rtrim(str_replace('\\', '/', $realAssets), '/') . '/') !== 0) {
            return false;
        }
        if ($this->isExcluded($real) || $this->isSkipped($path)) {
            return false;
        }
        return $path;
    }

    /**
     * Content of a folder for the tree: folders first, then files.
     *
     * @return array|false list of array(name, path, dir, size)
     */
    public function listDir($path)
    {
        $path = $this->clean($path);
        if ($path === false || !is_dir($this->base . $path)) {
            return false;
        }
        $dirs = $files = array();
        $list = @scandir($this->base . $path);
        if ($list === false) {
            return false;
        }
        foreach ($list as $name) {
            if ($name === '.' || $name === '..' || in_array($name, self::SKIP_NAMES, true)) {
                continue;
            }
            $abs = $this->base . $path . '/' . $name;
            if (is_link($abs)) {
                continue;
            }
            $isDir = is_dir($abs);
            if ($this->isExcluded(str_replace('\\', '/', (string)realpath($abs)) . ($isDir ? '/' : ''))) {
                continue;
            }
            $item = array('name' => $name, 'path' => $path . '/' . $name, 'dir' => $isDir, 'size' => $isDir ? 0 : (int)@filesize($abs));
            if ($isDir) {
                $dirs[] = $item;
            } else {
                $files[] = $item;
            }
        }
        $sort = function ($a, $b) {
            return strnatcasecmp($a['name'], $b['name']);
        };
        usort($dirs, $sort);
        usort($files, $sort);
        return array_merge($dirs, $files);
    }

    /**
     * Folders and files of assets/ named in the code of the elements:
     * "assets/<type>/<name>" when it exists (a folder, or a file).
     *
     * @param string[] $sources code of the elements
     * @return string[] paths
     */
    public function detect(array $sources)
    {
        $found = array();
        foreach ($sources as $src) {
            if (!preg_match_all('#assets/([A-Za-z0-9_.-]+)/([A-Za-z0-9_.-]+)#', (string)$src, $m, PREG_SET_ORDER)) {
                continue;
            }
            foreach ($m as $hit) {
                $first = $hit[1];
                $second = rtrim($hit[2], '.');
                if ($second === '' || in_array(strtolower($first), self::NOT_DETECTED, true)) {
                    continue;
                }
                $path = $this->clean('assets/' . $first . '/' . $second);
                if ($path !== false) {
                    $found[$path] = $path;
                }
            }
        }
        natcasesort($found);
        return array_values($found);
    }

    /**
     * Files to add to the archive.
     *
     * @param string[] $paths folders and files chosen on the page
     * @return array files (zip path => absolute path), skipped (paths not valid), size (bytes)
     * @throws RuntimeException more than MAX_FILES files
     */
    public function collect(array $paths)
    {
        $files = array();
        $skipped = array();
        $size = 0;
        foreach ($paths as $p) {
            $path = $this->clean($p);
            if ($path === false) {
                if (trim((string)$p) !== '') {
                    $skipped[] = (string)$p;
                }
                continue;
            }
            $abs = $this->base . $path;
            if (is_file($abs)) {
                $this->add($files, $size, $path, $abs);
                continue;
            }
            $it = new RecursiveIteratorIterator(
                new RecursiveCallbackFilterIterator(
                    new RecursiveDirectoryIterator($abs, FilesystemIterator::SKIP_DOTS),
                    function ($cur) {
                        /** @var SplFileInfo $cur */
                        if ($cur->isLink() || in_array($cur->getFilename(), self::SKIP_NAMES, true)) {
                            return false;
                        }
                        $real = str_replace('\\', '/', (string)$cur->getRealPath()) . ($cur->isDir() ? '/' : '');
                        return !$this->isExcluded($real);
                    }
                ),
                RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($it as $f) {
                /** @var SplFileInfo $f */
                if (!$f->isFile()) {
                    continue;
                }
                $rel = substr(str_replace('\\', '/', $f->getPathname()), strlen($this->base));
                $this->add($files, $size, $rel, $f->getPathname());
            }
        }
        ksort($files);
        return array('files' => $files, 'skipped' => $skipped, 'size' => $size);
    }

    private function add(array &$files, &$size, $rel, $abs)
    {
        if (isset($files[$rel])) {
            return;
        }
        if (count($files) >= self::MAX_FILES) {
            throw new RuntimeException('max_files');
        }
        $files[$rel] = $abs;
        $size += (int)@filesize($abs);
    }

    private function isExcluded($real)
    {
        foreach ($this->excluded as $dir) {
            if (strpos($real, $dir) === 0 || $real === rtrim($dir, '/')) {
                return true;
            }
        }
        return false;
    }

    private function isSkipped($path)
    {
        foreach (explode('/', $path) as $part) {
            if (in_array($part, self::SKIP_NAMES, true)) {
                return true;
            }
        }
        return false;
    }
}
