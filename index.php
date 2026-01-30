<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
set_time_limit(300);

require_once 'scraper.php';

$currentYear = date('Y');
$startYear = isset($_GET['start_year']) ? intval($_GET['start_year']) : 2022;
$endYear = isset($_GET['end_year']) ? intval($_GET['end_year']) : $currentYear;

$startYear = max(2022, min($startYear, $currentYear));
$endYear = max($startYear, min($endYear, $currentYear));

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$articlesPerPage = 50;

$cacheFile = "cache_articles_{$startYear}_{$endYear}.json";
$cacheTime = 1800;
$forceRefresh = isset($_GET['refresh']) && $_GET['refresh'] == '1';

if (!$forceRefresh && file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheTime)) {
    $allArticles = json_decode(file_get_contents($cacheFile), true);
    $fromCache = true;
} else {
    $scraper = new ArticleScraper();
    $allArticles = $scraper->scrapeTheVerge($startYear, $endYear);
    file_put_contents($cacheFile, json_encode($allArticles));
    $fromCache = false;
}

$totalArticles = count($allArticles);
$totalPages = ceil($totalArticles / $articlesPerPage);
$offset = ($page - 1) * $articlesPerPage;
$articles = array_slice($allArticles, $offset, $articlesPerPage);

$hasPrevious = $page > 1;
$hasNext = $page < $totalPages;
$previousPage = $page - 1;
$nextPage = $page + 1;

$queryParams = ['start_year' => $startYear, 'end_year' => $endYear];
$queryString = http_build_query($queryParams);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Title Aggregator</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header class="text-center border-bottom">
            <h1>THE VERGE ARTICLES</h1>
            
                <div class="btn-group">
                    <?php
                    $years = [
                        ['2022', 2022, 2022],
                        ['2023', 2023, 2023],
                        ['2024', 2024, 2024],
                        ['2025', 2025, 2025],
                        ['2026', 2026, 2026],
                        ['All', 2022, $currentYear],
                    ];
                    
                    foreach ($years as list($label, $start, $end)):
                        $active = ($start == $startYear && $end == $endYear) ? 'btn-active' : '';
                        $url = "?start_year={$start}&end_year={$end}";
                    ?>
                        <a href="<?php echo $url; ?>" class="btn <?php echo $active; ?>">
                            <?php echo $label; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            
            <p class="info">
                Total: <?php echo number_format($totalArticles); ?> articles
                <?php if ($totalPages > 1): ?>
                    | Page <?php echo $page; ?> of <?php echo number_format($totalPages); ?>
                <?php endif; ?>
            </p>
        </header>
        
        <main>
            <?php if (empty($articles)): ?>
                <div class="text-center box">
                    <p><strong>No articles found</strong></p>
                    <p><a href="?<?php echo $queryString; ?>&refresh=1">Try refreshing the data</a></p>
                </div>
            <?php else: ?>
                <div class="grid">
                    <?php 
                    $startNumber = $offset + 1;
                    foreach ($articles as $index => $article): 
                        $articleNumber = $startNumber + $index;
                    ?>
                        <div class="card">
                            <a href="<?php echo htmlspecialchars($article['link']); ?>" 
                               target="_blank" 
                               rel="noopener noreferrer"
                               class="card-title">
                                <?php echo htmlspecialchars($article['title']); ?>
                            </a>
                            <div class="card-date"><?php echo htmlspecialchars($article['date_formatted']); ?></div>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php if ($totalPages > 1): ?>
                        <div class="nav" style="grid-column: 1 / -1;">
                            <div>
                                <?php if ($hasPrevious): ?>
                                    <a href="?<?php echo $queryString; ?>&page=<?php echo $previousPage; ?>"> PREVIOUS</a>
                                <?php endif; ?>
                            </div>
                            <div>PAGE <?php echo $page; ?> OF <?php echo number_format($totalPages); ?></div>
                            <div>
                                <?php if ($hasNext): ?>
                                    <a href="?<?php echo $queryString; ?>&page=<?php echo $nextPage; ?>">NEXT </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>