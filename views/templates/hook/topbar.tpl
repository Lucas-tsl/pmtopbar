{**
 * Physiomins — Barre d'information défilante (module pmtopbar)
 * @author Lucas Troteseil <https://lucas-troteseil.fr/> · AFL-3.0
 * Une diapositive « avis » + des messages promo. Chevrons si plus d'une diapositive.
 * Les diapositives sont empilées (grille) : la hauteur ne saute pas d'un message à l'autre.
 *}
{assign var="pmtb_count" value=$pmtb.slides|count}
<div class="pm-topbar{if $pmtb_count > 1} pm-topbar--multi{/if}" id="pm-topbar"
     {if $pmtb_count > 1}role="region" aria-roledescription="{l s='carrousel' mod='pmtopbar'}" aria-label="{l s='Informations de la boutique' mod='pmtopbar'}"{/if}
     data-interval="{$pmtb.interval|intval}"
     style="--pmtb-text:{$pmtb.color_text|escape:'html':'UTF-8'};--pmtb-stars:{$pmtb.color_stars|escape:'html':'UTF-8'};background-color:{$pmtb.slides[0].bg|escape:'html':'UTF-8'}">

    {if $pmtb_count > 1}
        <button type="button" class="pm-topbar__nav pm-topbar__nav--prev" aria-controls="pm-topbar-track" aria-label="{l s='Message précédent' mod='pmtopbar'}">
            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
        </button>
    {/if}

    <ul class="pm-topbar__track" id="pm-topbar-track">
        {foreach from=$pmtb.slides item=slide name=pmtb}
            <li class="pm-topbar__slide pm-topbar__slide--{$slide.type}{if $smarty.foreach.pmtb.first} is-active{/if}"
                data-bg="{$slide.bg|escape:'html':'UTF-8'}"
                {if $pmtb_count > 1}role="group" aria-roledescription="{l s='diapositive' mod='pmtopbar'}" aria-label="{$smarty.foreach.pmtb.iteration} / {$pmtb_count}"{/if}
                {if !$smarty.foreach.pmtb.first}aria-hidden="true"{/if}>

                {if $slide.type == 'rating'}
                    {if $pmtb.link}<a class="pm-topbar__content" href="{$pmtb.link|escape:'html':'UTF-8'}">{else}<p class="pm-topbar__content">{/if}
                        {if $pmtb.rating > 0}
                            <span class="pm-topbar__stars" role="img" aria-label="{l s='Note moyenne : %s sur 5' sprintf=[$pmtb.rating_display] mod='pmtopbar'}">
                                <span class="pm-topbar__stars-bg" aria-hidden="true">{for $s=1 to 5}<svg viewBox="0 0 24 24" focusable="false"><path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>{/for}</span>
                                <span class="pm-topbar__stars-fg" aria-hidden="true" style="width:{$pmtb.rating_percent|floatval}%">{for $s=1 to 5}<svg viewBox="0 0 24 24" focusable="false"><path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>{/for}</span>
                            </span>
                            <strong class="pm-topbar__score" aria-hidden="true">{$pmtb.rating_display}/5</strong>
                        {/if}
                        {if $slide.text}
                            <span class="pm-topbar__text{if $slide.text_short} pm-topbar__text--long{/if}">{$slide.text|escape:'html':'UTF-8'}</span>
                            {if $slide.text_short}<span class="pm-topbar__text pm-topbar__text--short">{$slide.text_short|escape:'html':'UTF-8'}</span>{/if}
                        {/if}
                    {if $pmtb.link}</a>{else}</p>{/if}
                {else}
                    <div class="pm-topbar__content pm-topbar__html">{$slide.html nofilter}</div>
                {/if}
            </li>
        {/foreach}
    </ul>

    {if $pmtb_count > 1}
        <button type="button" class="pm-topbar__nav pm-topbar__nav--next" aria-controls="pm-topbar-track" aria-label="{l s='Message suivant' mod='pmtopbar'}">
            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M8.59 16.59 10 18l6-6-6-6-1.41 1.41L13.17 12z"/></svg>
        </button>
    {/if}
</div>
