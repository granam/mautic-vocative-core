<?php
// A Mautic plugin can be installed by copying a directory, without Composer, so its libraries are inside the bundle.
// Their namespaces are rewritten, so that they cannot clash with another plugin's copy.
// Usage: php bundle.php <source dir> <its namespace> <target dir> <its namespace> [<file or dir in the source dir>…]

if ($argc < 5) {
    fwrite(STDERR, "Usage: php {$argv[0]} <source dir> <namespace> <target dir> <namespace> [<file or dir>…]\n");
    exit(2);
}
[, $sourceDir, $sourceNamespace, $targetDir, $targetNamespace] = $argv;

/** @return list<string> relative paths */
function findFiles(string $dir): array
{
    $files = [];
    if (is_dir($dir)) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            $files[] = substr($file->getPathname(), strlen($dir) + 1);
        }
    }

    return $files;
}

function fail(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

$files = [];
foreach (array_slice($argv, 5) ?: ['.'] as $path) {
    if (is_file("$sourceDir/$path")) {
        $files[] = $path;
        continue;
    }
    $found = findFiles($path === '.' ? $sourceDir : "$sourceDir/$path");
    if ($found === []) {
        fail("Nothing to copy in $sourceDir/$path");
    }
    foreach ($found as $file) {
        $files[] = $path === '.' ? $file : "$path/$file";
    }
}

foreach (findFiles($targetDir) as $outdatedFile) {
    unlink("$targetDir/$outdatedFile");
}
foreach ($files as $file) {
    $content = file_get_contents("$sourceDir/$file");
    if ($content === false) {
        fail("Cannot read $sourceDir/$file");
    }
    if (str_ends_with($file, '.php')) {
        $content = preg_replace(
            '~(?<![\w\\\\])' . preg_quote($sourceNamespace, '~') . '(?=[\\\;])~',
            strtr($targetNamespace, ['\\' => '\\\\']),
            $content
        );
        if (!str_contains($content, "\nnamespace $targetNamespace")) {
            fail("$sourceDir/$file is not in the namespace $sourceNamespace");
        }
        $withoutTarget = str_replace($targetNamespace, '', str_replace('\\\\', '\\', $content)); // in strings too
        if (preg_match('~' . preg_quote($sourceNamespace, '~') . '\b~', $withoutTarget) === 1) {
            fail("The namespace $sourceNamespace stayed in $file");
        }
    }
    $directory = dirname("$targetDir/$file");
    if (!is_dir($directory) && !mkdir($directory, 0777, true)) {
        fail("Cannot create $directory");
    }
    if (file_put_contents("$targetDir/$file", $content) === false) {
        fail("Cannot write $targetDir/$file");
    }
}
