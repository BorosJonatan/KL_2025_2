<?php

$actorVal = htmlspecialchars($filters['actor'] ?? '', ENT_QUOTES);
$studioVal = htmlspecialchars($filters['studio'] ?? '', ENT_QUOTES);
$categoryVal = htmlspecialchars($filters['category'] ?? '', ENT_QUOTES);
echo <<<HTML
    <form method="get" action="/films" style="margin-bottom:1rem;">
        <input type="text" name="actor" placeholder="Actor name" value="{$actorVal}">
        <input type="text" name="studio" placeholder="Studio" value="{$studioVal}">
        <input type="text" name="category" placeholder="Category name or id" value="{$categoryVal}">
        <button type="submit">Filter</button>
        <a href="/films">Clear</a>
    </form>
HTML;

$tableBody = "";
foreach ($films as $film) {
    $subtitleMark = !empty($film->subtitle) ? '✓' : '—';
    $avgRating = round($film->getAverageRating(), 2);
    $stars = str_repeat('★', round($avgRating)) . str_repeat('☆', 5 - round($avgRating));
    $tableBody .= <<<HTML
            <tr>
                <td>{$film->id}</td>
                <td>{$film->name}</td>
                <td>{$film->age_restr}</td>
                <td>{$film->studio}</td>
                <td>{$film->director_name}</td>
                <td>{$film->category_name}</td>
                <td>{$film->lang}</td>
                <td>{$film->actors}</td>
                <td>{$subtitleMark}</td>
                <td>{$film->text}</td>
                <td>{$stars} ({$avgRating})</td>
                <td><img src="{$film->picts}" style="width:128px;height:156px;"></td>
                <td>
                    <form method="POST" action="/films">
                    <input type="hidden" name="film_id" value="{$film->id}">
                    <select name="rating">
                        <option value="1">★☆☆☆☆</option>
                        <option value="2">★★☆☆☆</option>
                        <option value="3">★★★☆☆</option>
                        <option value="4">★★★★☆</option>
                        <option value="5">★★★★★</option>
                    </select>
                    <button type="submit">Submit rating</button>
                </form>
                </td>
                <td class='flex float-right'>
                    <form method='post' action='/films/edit'>
                        <input type='hidden' name='id' value='{$film->id}'>
                        <button class="btn btn-primary" type='submit' name='btn-edit' title='Módosít'><i class='fa fa-edit'>Módosít</i></button>
                    </form>
                    <form method='post' action='/films'>
                        <input type='hidden' name='id' value='{$film->id}'>
                        <input type='hidden' name='_method' value='DELETE'>
                        <button class="btn btn-danger" type='submit' name='btn-del' title='Töröl'><i class='fa fa-trash trash'>Töröl</i></button>
                    </form>
                </td>
            </tr>
            HTML;
}

$html = <<<HTML
        <div class="table-wrapper">
            <table id='admin-films-table' class='admin-films-table'>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Név</th>
                        <th>Korhatár</th>
                        <th>Stúdio</th>
                        <th>Rendező</th>
                        <th>Kategória</th>
                        <th>Nyelv</th>
                        <th>Szereplők</th>
                        <th>Felirat?</th>
                        <th>Leírás</th>
                        <th>Értékelés</th>
                        <th>Borító</th>
                        <th>Értékelő</th>
                        <th>
                            <form method='post' action='/films/create'>
                                <button class="btn btn-primary" type="submit" name='btn-plus' title='Új'>Új</button>
                            </form>
                        </th>
                    </tr>
                </thead>
                <tbody>%s</tbody>
                <tfoot>
                </tfoot>
            </table>
        </div>
        HTML;

echo sprintf($html, $tableBody);