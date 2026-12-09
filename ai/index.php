<?php
$SOURCE_DIR="../src/";

echo "<html><head></head><body><pre>";


$dir = new RecursiveDirectoryIterator($SOURCE_DIR, RecursiveDirectoryIterator::SKIP_DOTS);
$iterator = new RecursiveIteratorIterator($dir, RecursiveIteratorIterator::SELF_FIRST);

foreach ($iterator as $file) {
    if ($file->isDir()) {
        //nichts bei Verzeichnissen
    } else {
        //Datei:
        if (str_ends_with($file->getPathname(),".php") || str_ends_with($file->getPathname(),".js") || str_ends_with($file->getPathname(),".html") ) {
            echo "Sourcecode der Datei " . $file->getPathname() . ";\n\n";
            $source=file_get_contents($file->getPathname());
            $source=str_replace("<","&lt;",$source);
            $source=str_replace(">","&gt;",$source);

            echo ( $source);
            echo "\n";

        }
    }
}

echo "</pre></body></html>";
