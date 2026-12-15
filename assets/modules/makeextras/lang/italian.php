<?php
/**
 * MakeExtras - Italiano
 */
$_mex['close']                = 'Chiudi';
$_mex['no_permission']        = 'Non hai i permessi per usare MakeExtras.';
$_mex['tab_create']           = 'Crea archivio';
$_mex['tab_archives']         = 'Archivi';
$_mex['tab_help']             = 'Guida';
$_mex['archive_name']         = 'Nome dell\'archivio';
$_mex['archive_name_help']    = 'Lettere, numeri, punto, trattino e underscore. L\'estensione .zip viene aggiunta automaticamente.';
$_mex['add_date']             = 'Aggiungi data e ora al nome';
$_mex['use_defaults']         = 'Proprietà: usa i valori predefiniti';
$_mex['use_defaults_help']    = 'Per gli extra da distribuire: le proprietà di snippet, plugin e moduli prendono i valori predefiniti invece di quelli impostati su questo sito.';
$_mex['archives_folder']      = 'Cartella degli archivi';
$_mex['folder_protected']     = 'Protetta dall\'accesso diretto';
$_mex['folder_not_protected'] = 'La cartella degli archivi contiene altri file, quindi MakeExtras non l\'ha protetta dall\'accesso diretto (.htaccess). Usa una cartella vuota dedicata agli archivi.';
$_mex['folder_invalid']       = 'La cartella degli archivi non può essere la root del sito o una cartella superiore';
$_mex['folder_create_error']  = 'Impossibile creare la cartella degli archivi';
$_mex['folder_not_writable']  = 'La cartella degli archivi non è scrivibile';
$_mex['select_all']           = 'Seleziona tutto';
$_mex['select_by_type']       = 'Per tipo';
$_mex['search']               = 'Filtra elementi...';
$_mex['expand_all']           = 'Espandi tutto';
$_mex['collapse_all']         = 'Comprimi tutto';
$_mex['selected']             = 'selezionati';
$_mex['uncategorized']        = 'Senza categoria';
$_mex['disabled']             = 'disattivato';
$_mex['locked']               = 'bloccato';
$_mex['no_elements']          = 'Nessun elemento trovato.';
$_mex['create_archive']       = 'Crea archivio';
$_mex['processing']           = 'Creazione dell\'archivio in corso...';
$_mex['nothing_selected']     = 'Seleziona almeno un elemento.';
$_mex['nothing_to_export']    = 'Nessuno degli elementi selezionati può essere esportato.';

$_mex['type_templates']       = 'Template';
$_mex['type_tvs']             = 'Template Variables';
$_mex['type_chunks']          = 'Chunk';
$_mex['type_snippets']        = 'Snippet';
$_mex['type_plugins']         = 'Plugin';
$_mex['type_modules']         = 'Moduli';

$_mex['file']                 = 'File';
$_mex['size']                 = 'Dimensione';
$_mex['date']                 = 'Data';
$_mex['actions']              = 'Azioni';
$_mex['download']             = 'Scarica';
$_mex['delete']               = 'Elimina';
$_mex['confirm_delete']       = 'Eliminare questo archivio?';
$_mex['deleted']              = 'eliminato';
$_mex['no_archives']          = 'Nessun archivio creato.';
$_mex['not_writable']         = 'non è scrivibile';

$_mex['archive_created']      = 'Archivio creato';
$_mex['archive_summary']      = '{files} file tpl, {size}';
$_mex['warnings']             = 'Da controllare prima di usare l\'archivio';
$_mex['invalid_request']      = 'Richiesta non valida o scaduta: ricarica la pagina e riprova.';
$_mex['invalid_file']         = 'File non valido';
$_mex['zip_missing']          = 'L\'estensione PHP ZipArchive non è disponibile.';
$_mex['zip_error']            = 'Impossibile creare l\'archivio';

$_mex['warn_tv_templates']    = 'La TV "{name}" è assegnata a template non inclusi nell\'archivio ({templates}): sul sito di destinazione verrà assegnata solo a template con lo stesso nome.';
$_mex['warn_multiline']       = '{type} "{name}": il campo {field} contiene degli a capo che l\'installer non può mantenere, sono stati sostituiti con spazi.';
$_mex['warn_disabled_lost']   = '{type} "{name}" è disattivato su questo sito: l\'installer non mantiene questo stato e verrà installato attivo.';
$_mex['warn_empty_code']      = '{type} "{name}" saltato: il codice è vuoto.';
$_mex['warn_snippet_php']     = 'Snippet "{name}": il codice contiene "<?php" e l\'installer manterrebbe solo la parte successiva. Controlla lo snippet prima di usare l\'archivio.';
$_mex['warn_no_events']       = 'Il plugin "{name}" non ha eventi assegnati.';

$_mex['help_html'] = '
<h3>Come funziona</h3>
<p>Seleziona gli elementi da esportare: tutti, tutti quelli di un tipo, un\'intera categoria o singoli elementi. Scrivi il nome dell\'archivio e premi <b>Crea archivio</b>. L\'archivio viene salvato nella cartella degli archivi e compare nella scheda <b>Archivi</b>, da dove puoi scaricarlo o eliminarlo.</p>
<h3>Cosa contiene l\'archivio</h3>
<p>Lo .zip contiene una cartella con il nome dell\'archivio e, al suo interno, un file .tpl per ogni elemento nelle cartelle dell\'installer di Evolution CMS:</p>
<ul>
<li><code>nome-archivio/install/assets/templates/</code>, <code>tvs/</code>, <code>chunks/</code>, <code>snippets/</code>, <code>plugins/</code>, <code>modules/</code></li>
</ul>
<p>La cartella principale segue la struttura degli zip scaricati da GitHub, richiesta dal modulo Extras.</p>
<p>Ogni .tpl mantiene la categoria, le proprietà, gli eventi e lo stato disattivato dei plugin, le impostazioni delle TV e la loro assegnazione ai template. Le proprietà vengono scritte nel formato classico (<code>&amp;chiave=Etichetta;tipo;valore</code>) con i valori impostati sul sito, oppure con i valori predefiniti se è attiva l\'opzione <b>Proprietà: usa i valori predefiniti</b>.</p>
<h3>Usare l\'archivio</h3>
<ul>
<li><b>Extras / MyExtras</b>: installa lo .zip così com\'è (caricamento o link). Per aggiungere i file dell\'extra, mettili nella cartella principale con la stessa struttura del sito (per esempio <code>nome-archivio/assets/snippets/mioextra/</code>).</li>
<li><b>Installer</b>: copia il contenuto della cartella principale nella root di un sito (così <code>install/assets</code> finisce dentro la cartella <code>install</code> di Evolution) e avvia l\'installer: gli elementi compaiono nelle opzioni di installazione.</li>
</ul>
<h3>File in assets</h3>
<p>I file in <code>assets/</code> usati dagli elementi non vengono inclusi: aggiungili a mano nella cartella principale dello .zip, con la stessa struttura del sito.</p>
<h3>Limiti dell\'installer</h3>
<ul>
<li>Gli elementi con lo stesso nome di elementi già presenti li aggiornano sul sito di destinazione. Un plugin con una descrizione diversa viene installato come nuovo plugin e quello esistente viene disattivato.</li>
<li>Le TV vengono assegnate ai template in base al nome.</li>
<li>Solo i plugin mantengono lo stato disattivato.</li>
<li>Gli elementi senza categoria vengono installati senza categoria.</li>
</ul>
<p>Impostazioni del modulo (scheda Configurazione del modulo): <code>&amp;archive_dir</code> cartella degli archivi, relativa alla root del sito o percorso assoluto.</p>
';
