<?php
$dir = __DIR__ . '/canvas';   // folder with the PNGs, next to this file
$urlDir = 'canvas';
$maxThumbnails = 1000; // show up to this many random thumbnails

// Only files named canvas<seed>.png or canvas<seed>-1.png (pdftoppm adds the page
// number -1), so no PDFs, no sub-folders, no stray files.
// scandir() is used instead of glob(): glob() treats characters like [ ] { } in the
// folder path as wildcards and then silently finds nothing.
$entries = is_dir($dir) ? scandir($dir) : false;
if ($entries === false) {
    die('Cannot read folder: ' . htmlspecialchars($dir, ENT_QUOTES, 'UTF-8'));
}
$entries = array_values(array_diff($entries, ['.', '..']));
$files = array_values(array_filter($entries, function ($name) {
    return preg_match('/^canvas[0-9]+(?:-[0-9]+)?\.png$/', $name) === 1;
}));

if (!$files) {
    die('No canvas images found in ' . htmlspecialchars($dir, ENT_QUOTES, 'UTF-8')
        . ' (' . count($entries) . ' entries, none named canvas<seed>[-1].png).');
}

shuffle($files);
$selectedFiles = array_slice($files, 0, min($maxThumbnails, count($files)));
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Random canvas</title>

<style>
  .thumbnails {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
  }

  .thumbnail {
    width: 150px;
    height: 150px;
    object-fit: cover;
    cursor: pointer;
  }

  .popup {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 1000;
    background: rgba(0, 0, 0, .8);
    align-items: center;
    justify-content: center;
    cursor: pointer;
  }

  .popup img {
    width: min(900px, 90vw);
    height: min(900px, 90vw);
    object-fit: contain;
    background: white;
  }

  .popup-content {
    text-align: center;
  }

  #popupCaption {
    color: white;
    margin-top: 10px;
    font-size: 16px;
  }
</style>
</head>
<body>

<div class="thumbnails">
<?php foreach ($selectedFiles as $file):
    $filename = $file;
    $imageUrl = $urlDir . '/' . rawurlencode($filename);
?>
  <img
    class="thumbnail"
    src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>"
    alt="<?= htmlspecialchars($filename, ENT_QUOTES, 'UTF-8') ?>"
    width="150" height="150"
    loading="lazy" decoding="async"
    onclick="showPng(this.src, this.alt)"
  >
<?php endforeach; ?>
</div>

<div id="popup" class="popup" role="dialog" aria-modal="true" onclick="hidePng()">
  <div class="popup-content">
    <img id="popupImage" alt="Canvas image">
    <div id="popupCaption"></div>
  </div>
</div>

<script>
  let popupTimer;

  function showPng(imageUrl, filename) {
    document.getElementById("popupImage").src = imageUrl;
    document.getElementById("popupCaption").textContent = filename;
    document.getElementById("popup").style.display = "flex";

    clearTimeout(popupTimer);
    popupTimer = setTimeout(hidePng, 3000); // closes by itself after 3 s
  }

  function hidePng() {
    clearTimeout(popupTimer);
    document.getElementById("popup").style.display = "none";
  }

  // Esc closes the popup, too
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") hidePng();
  });
</script>

</body>
</html>
