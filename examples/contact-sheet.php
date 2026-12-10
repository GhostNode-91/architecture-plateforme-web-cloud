<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

if ($argc !== 3 || !is_file($argv[1])) {
    fwrite(STDERR, "Usage: php examples/contact-sheet.php <video> <output.jpg>\n");
    exit(1);
}

$video = realpath($argv[1]);
$output = $argv[2];
if (strtolower(pathinfo($output, PATHINFO_EXTENSION)) !== 'jpg') {
    fwrite(STDERR, "Use a .jpg output path.\n");
    exit(1);
}

$seconds = shell_exec('ffprobe -v error -show_entries format=duration -of csv=p=0 ' . escapeshellarg($video));
if (!is_numeric(trim($seconds ?? '')) || (float) $seconds <= 0) {
    fwrite(STDERR, "Video duration unavailable.\n");
    exit(1);
}

$interval = (float) $seconds / 4;
$filter = sprintf(
    'fps=1/%.8F:start_time=0,scale=320:180:force_original_aspect_ratio=decrease,pad=320:180:(ow-iw)/2:(oh-ih)/2,tile=2x2',
    $interval
);
$command = 'ffmpeg -hide_banner -loglevel error -nostdin -n -i ' . escapeshellarg($video)
    . ' -an -vf ' . escapeshellarg($filter)
    . ' -frames:v 1 -update 1 -q:v 3 ' . escapeshellarg($output);
passthru($command, $status);
exit($status);
