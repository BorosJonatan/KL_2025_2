<?php
use App\Models\Film;
if (!isset($film) || $film === null) {
    $film = new Film();
}
$checked = $film->subtitle ? 'checked' : '';
$action = "/films";
    $html = <<<HTML
        <form method='post' action='{$action}'>
            <input type='hidden' name='_method' value='PATCH'>
            <input type="hidden" name="id" value="{$film->id}">
            <fieldset>
                <label for="film">Név</label>
                <input type="text" name="name" id="name" value="{$film->name}">
                <br>
                <label for="film">Korhatár</label>
                <input type="text" name="age_restr" id="age_restr" value="{$film->age_restr}">
                <br>
                <label for="film">Stúdio</label>
                <input type="text" name="studio" id="studio" value="{$film->studio}">
                <br>
                <label for="film">Rendező</label>
                <input type="text" name="director_id" id="director_id" value="{$film->director_id}">
                <br>
                <label for="film">Kategória</label>
                <input type="text" name="category_id" id="category_id" value="{$film->category_id}">
                <br>
                <label for="film">Nyelv</label>
                <input type="text" name="lang" id="lang" value="{$film->lang}">
                <br>
                <label for="film">Van-e felirat?</label>
                <input type="hidden" name="subtitle" value="0">
                <input type="checkbox" name="subtitle" value="1" {$checked}>
                <br>
                <label for="film">Leírás</label>
                <input type="text" name="text" id="text" value="{$film->text}">
                <br>
                <label for="film">Borító</label>
                <input type="text" name="picts" id="picts" value="{$film->picts}">
                <hr>
                <button class="btn btn-primary" type="submit" name="btn-save">Mentés</button>
                <a class="btn btn-secondary" href="/films">Mégse</a>
            </fieldset>
        </form>
    HTML;
    echo $html;