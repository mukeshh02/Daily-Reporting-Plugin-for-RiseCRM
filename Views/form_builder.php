<?php
$form_fields      = $form_fields ?? [];
$departments      = $departments ?? [];
$selected_dept_id = $selected_dept_id ?? 0;

$dept_info = array_filter($departments, function($d) use ($selected_dept_id) { return $d->id == $selected_dept_id; });
$dept      = $dept_info ? reset($dept_info) : null;
$dept_name = $dept ? htmlspecialchars($dept->name) : app_lang('dr_tab_form_builder');

$fields_json = json_encode(array_values($form_fields));
$csrf_name   = csrf_token();
$csrf_hash   = csrf_hash();
?>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>

<!-- ═══════════════════════════════════════════════════════════
     FORM BUILDER — palette tokens from Rise CRM 1E202D
     Dark mode is auto-detected by JS (body bg = #1C1F26)
     ═══════════════════════════════════════════════════════════ -->
<style>
/* ── Light mode (default) ────────────────────────────────── */
#dr-fb-root {
    --fb-bg-page    : #f4f5f7;
    --fb-bg-surface : #ffffff;
    --fb-bg-raised  : #f8f9fa;
    --fb-bg-input   : #e9ecef;
    --fb-bg-inset   : #dee2e6;
    --fb-border     : #dee2e6;
    --fb-primary    : #4361ee;
    --fb-accent     : #4361ee;
    --fb-text-body  : #495057;
    --fb-text-muted : #6c757d;
    --fb-text-light : #212529;
    --fb-text-white : #ffffff;
    --fb-success    : #198754;
    --fb-danger     : #dc3545;
}

/* ── Dark mode (added by JS when body bg = #1C1F26) ─────── */
#dr-fb-root.fb-dark {
    --fb-bg-page    : #1C1F26;   /* deepest page bg        */
    --fb-bg-surface : #252932;   /* cards / navbar         */
    --fb-bg-raised  : #272B35;   /* elevated panels        */
    --fb-bg-input   : #2f3541;   /* borders / form-control */
    --fb-bg-inset   : #20242C;   /* input focus bg         */
    --fb-border     : #2f3541;
    --fb-primary    : #5867dd;   /* btn-primary            */
    --fb-accent     : #5b73e8;   /* active / links         */
    --fb-text-body  : #898fa9;   /* default text           */
    --fb-text-muted : #898fa9;
    --fb-text-light : #ccc;      /* input values           */
    --fb-text-white : #ffffff;
    --fb-success    : #3ecf8e;
    --fb-danger     : #f55;
}

/* ── Layout ─────────────────────────────────────────────── */
.dr-fb-layout      {
    display: flex;
    height: calc(100vh - 220px); /* full viewport minus header/tabs */
    min-height: 480px;
    overflow: hidden;            /* prevent outer scroll */
}

.dr-fb-palette {
    width: 200px; min-width: 200px;
    padding: 16px 12px;
    overflow-y: auto;            /* palette itself can scroll if needed */
    flex-shrink: 0;
    background: var(--fb-bg-surface);
    border-right: 1px solid var(--fb-border);
}
.dr-fb-canvas-wrap {
    flex: 1;
    padding: 16px;
    overflow-y: auto;            /* ← ONLY this area scrolls */
    min-width: 0;
    background: var(--fb-bg-page);
}
.dr-fb-panel {
    width: 270px; min-width: 270px;
    padding: 16px 14px;
    overflow-y: auto;            /* panel scrolls if options are long */
    flex-shrink: 0;
    background: var(--fb-bg-surface);
    border-left: 1px solid var(--fb-border);
}
#dr-fb-canvas {
    min-height: 500px; /* Crucial for dropping into empty forms */
    padding-bottom: 30px;
}

/* ── Palette tile ───────────────────────────────────────── */
.dr-palette-item {
    cursor:grab; user-select:none;
    display:flex; align-items:center; gap:8px;
    background: var(--fb-bg-raised);
    border: 1px solid var(--fb-border) !important;
    border-radius:4px; padding:8px 10px;
    color: var(--fb-text-body);
    transition: background .15s, border-color .15s;
}
.dr-palette-item:hover {
    background: var(--fb-bg-input);
    border-color: var(--fb-accent) !important;
    color: var(--fb-accent);
}
.dr-palette-label { font-size:12px; }

/* ── Section labels ─────────────────────────────────────── */
.dr-fb-section-label {
    font-size:11px; font-weight:700;
    text-transform:uppercase; letter-spacing:.06em;
    color: var(--fb-text-muted);
}
.dr-fb-field-label {
    font-size:10px; font-weight:700;
    text-transform:uppercase; letter-spacing:.07em;
    color: var(--fb-text-muted);
    display:block; margin-bottom:5px;
}
.dr-fb-hint { font-size:12px; color: var(--fb-text-muted); }

/* ── Canvas field card ──────────────────────────────────── */
.dr-field-card {
    display:flex; align-items:flex-start; gap:10px;
    background: var(--fb-bg-raised);
    border: 1px solid var(--fb-border);
    border-radius:5px; padding:10px 14px; margin-bottom:8px;
    cursor:pointer;
    transition: border-color .15s, box-shadow .15s, background .15s;
}
.dr-field-card:hover {
    background: var(--fb-bg-surface);
    border-color: var(--fb-accent);
}
.dr-field-card.active {
    background: var(--fb-bg-surface);
    border-color: var(--fb-accent);
    border-left: 3px solid var(--fb-accent);
    box-shadow: 0 0 0 3px rgba(91,115,232,.12);
}
.dr-field-card.sortable-ghost { opacity:.3; }
.dr-field-card.sortable-drag  { box-shadow: 0 6px 20px rgba(0,0,0,.25); }

/* Drag handle */
.dr-drag-handle {
    cursor:grab; font-size:16px; line-height:1; padding-top:2px; flex-shrink:0;
    color: var(--fb-text-muted); opacity:.45; transition: opacity .15s;
}
.dr-field-card:hover .dr-drag-handle { opacity:1; }

/* Card content */
.dr-card-body    { flex:1; min-width:0; }
.dr-card-label   { font-size:13px; font-weight:600; margin-bottom:6px; color: var(--fb-text-light); }
.dr-card-preview { font-size:11px; }
/* preview inputs inherit dark theme via form-control class override */
.dr-card-preview .form-control,
.dr-card-preview input,
.dr-card-preview select,
.dr-card-preview textarea {
    background: var(--fb-bg-inset) !important;
    border-color: var(--fb-border) !important;
    color: var(--fb-text-body) !important;
    font-size:12px !important; padding:3px 8px !important;
}
.dr-card-actions { display:flex; gap:5px; align-items:center; flex-shrink:0; }

/* Badges */
.dr-badge {
    display:inline-block; padding:2px 7px; border-radius:3px;
    font-size:10px; font-weight:600; letter-spacing:.03em;
}
.dr-badge-type  { background: var(--fb-bg-input); color: var(--fb-text-muted); }
.dr-badge-width { background: var(--fb-primary);  color: #fff; }

/* ── Empty state ────────────────────────────────────────── */
#dr-fb-empty {
    border: 2px dashed var(--fb-border);
    border-radius:6px; color: var(--fb-text-muted);
    background: var(--fb-bg-raised);
}
.dr-fb-empty-icon { width:36px; height:36px; display:block; margin:0 auto 10px; opacity:.25; }

/* ── Settings panel inputs ──────────────────────────────── */
#dr-fb-settings .form-control,
#dr-fb-settings select,
#dr-fb-settings textarea,
#dr-fb-settings input[type="text"] {
    background: var(--fb-bg-inset) !important;
    border-color: var(--fb-border) !important;
    color: var(--fb-text-light) !important;
}
#dr-fb-settings .form-control:focus,
#dr-fb-settings textarea:focus,
#dr-fb-settings select:focus {
    background: var(--fb-bg-page) !important;
    border-color: var(--fb-accent) !important;
}
#dr-fb-settings label { color: var(--fb-text-body); }
#dr-fb-settings hr    { border-color: var(--fb-border); }

/* Width btn group */
#dr-fb-width-group .btn-primary {
    background: var(--fb-primary) !important;
    border-color: var(--fb-primary) !important;
    color: #fff !important;
}
#dr-fb-width-group .btn-default {
    background: var(--fb-bg-input) !important;
    border-color: var(--fb-border) !important;
    color: var(--fb-text-body) !important;
}

/* Messages */
#dr-fb-panel-msg { font-size:12px; }
#dr-fb-panel-msg.msg-success { color: var(--fb-success); }
#dr-fb-panel-msg.msg-error   { color: var(--fb-danger);  }
#dr-fb-save-status { font-size:11px; color: var(--fb-success); }
</style>

<!-- ── Inject dark class BEFORE render to avoid flash ── -->
<script>
(function() {
    var root = document.getElementById('dr-fb-root');
    if (!root) return;
    try {
        var bg = window.getComputedStyle(document.body).backgroundColor;
        /* #1C1F26 = Rise CRM dark theme page background */
        if (bg === 'rgb(28, 31, 38)') {
            root.classList.add('fb-dark');
        }
    } catch(e) {}
})();
</script>

<div class="card border-top-0 rounded-top-0 xs-no-bottom-margin" id="dr-fb-root">

    <!-- Header -->
    <div class="card-header clearfix">
        <div class="float-start d-flex align-items-center">
            <a href="javascript:void(0);" id="dr-fb-back" class="mr10 text-off"
               title="<?php echo app_lang('back'); ?>">
                <i data-feather="arrow-left" class="icon-16"></i>
            </a>
            <h5 class="mb0">
                <i data-feather="sliders" class="icon-16 mr5"></i>
                <span id="dr-fb-dept-label"><?php echo $dept_name; ?></span>
                &mdash; <?php echo app_lang('dr_tab_form_builder'); ?>
            </h5>
        </div>
        <div class="float-end d-flex align-items-center">
            <small id="dr-fb-save-status" class="mr15"></small>
        </div>
    </div>

    <div class="dr-fb-layout">

        <!-- ── Palette ───────────────────────────────────────── -->
        <div id="dr-fb-palette" class="dr-fb-palette">
            <p class="mb12 dr-fb-section-label">Form Components</p>
            <?php
            $components = [
                ['type'=>'text',     'icon'=>'type',         'label'=>'Text Input'],
                ['type'=>'number',   'icon'=>'hash',         'label'=>'Number Input'],
                ['type'=>'textarea', 'icon'=>'align-left',   'label'=>'Multi-line'],
                ['type'=>'select',      'icon'=>'chevron-down', 'label'=>'Dropdown'],
                ['type'=>'multiselect', 'icon'=>'menu',         'label'=>'Multi-Select'],
                ['type'=>'checkbox',    'icon'=>'check-square', 'label'=>'Checkbox'],
                ['type'=>'radio',       'icon'=>'disc',         'label'=>'Radio Button'],
                ['type'=>'date',        'icon'=>'calendar',     'label'=>'Date Picker'],
                ['type'=>'heading',     'icon'=>'type',         'label'=>'Heading'],
                ['type'=>'paragraph',   'icon'=>'align-left',   'label'=>'Description'],
            ];
            foreach ($components as $c): ?>
            <div class="dr-palette-item mb8" data-type="<?php echo $c['type']; ?>">
                <i data-feather="<?php echo $c['icon']; ?>" class="icon-14"></i>
                <span class="dr-palette-label"><?php echo $c['label']; ?></span>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- ── Canvas ────────────────────────────────────────── -->
        <div class="dr-fb-canvas-wrap">
            <p class="dr-fb-hint mb15">
                <i data-feather="info" class="icon-12 mr5"></i>
                <strong>Double-click</strong> or <strong>Drag</strong> components to add &bull; Click fields to edit
            </p>
            <div id="dr-fb-canvas"></div>
            <div id="dr-fb-empty" class="text-center p30" style="display:none;">
                <i data-feather="layout" class="dr-fb-empty-icon"></i>
                <p class="mb4" style="font-size:13px; font-weight:600;"><?php echo app_lang('dr_no_fields_yet'); ?></p>
                <small>Drag a component from the left panel to start.</small>
            </div>
        </div>

        <!-- ── Settings ──────────────────────────────────────── -->
        <div id="dr-fb-settings" class="dr-fb-panel" style="display:none;">
            <div class="d-flex align-items-center justify-content-between mb15">
                <strong class="dr-fb-section-label">Field Settings</strong>
                <a href="javascript:void(0);" id="dr-fb-close-panel" class="text-off">
                    <i data-feather="x" class="icon-14"></i>
                </a>
            </div>

            <input type="hidden" id="dr-fb-field-id">

            <div class="form-group mb12">
                <label class="dr-fb-field-label">Label *</label>
                <input type="text" id="dr-fb-f-label" class="form-control form-control-sm"
                       placeholder="e.g. Tasks Completed">
            </div>

            <div class="form-group mb12">
                <label class="dr-fb-field-label">Field Type</label>
                <select id="dr-fb-f-type" class="form-control form-control-sm">
                    <?php
                    $field_types = [
                        'text'        => 'Text Input',
                        'number'      => 'Number Input',
                        'textarea'    => 'Multi-line',
                        'select'      => 'Dropdown',
                        'multiselect' => 'Multi-Select',
                        'checkbox'    => 'Checkbox',
                        'radio'       => 'Radio Button',
                        'date'        => 'Date Picker',
                        'heading'     => 'Heading',
                        'paragraph'   => 'Description',
                    ];
                    foreach ($field_types as $val => $lbl): ?>
                    <option value="<?php echo $val; ?>"><?php echo $lbl; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group mb12" id="dr-fb-options-group" style="display:none;">
                <label class="dr-fb-field-label">
                    Options
                    <span style="font-size:9px; font-weight:400; text-transform:none; opacity:.7;">(one per line)</span>
                </label>
                <textarea id="dr-fb-f-options" class="form-control form-control-sm" rows="5"
                          placeholder="Option A&#10;Option B&#10;Option C"></textarea>
            </div>

            <div class="form-group mb12" id="dr-fb-placeholder-group">
                <label class="dr-fb-field-label" for="dr-fb-f-placeholder">Placeholder Hint</label>
                <input type="text" id="dr-fb-f-placeholder" class="form-control form-control-sm" placeholder="e.g. Type here...">
            </div>

            <div class="form-group mb12" id="dr-fb-default-group">
                <label class="dr-fb-field-label" for="dr-fb-f-default">Default Value</label>
                <input type="text" id="dr-fb-f-default" class="form-control form-control-sm" placeholder="e.g. 100">
            </div>

            <div class="form-group mb12">
                <label class="dr-fb-field-label" for="dr-fb-f-help">Help Text</label>
                <input type="text" id="dr-fb-f-help" class="form-control form-control-sm" placeholder="Extra instructions...">
            </div>

            <div class="form-group mb12" id="dr-fb-required-group">
                <label class="dr-fb-field-label">Required</label>
                <div class="mt4">
                    <input type="checkbox" id="dr-fb-f-required" class="form-check-input">
                    <label class="form-check-label ml6" for="dr-fb-f-required">Mark as required</label>
                </div>
            </div>

            <div class="form-group mb12">
                <label class="dr-fb-field-label">Column Width</label>
                <div class="btn-group w-100 mt4" role="group" id="dr-fb-width-group">
                    <button type="button" class="btn btn-default btn-sm dr-fb-width-btn" data-width="quarter">1/4</button>
                    <button type="button" class="btn btn-default btn-sm dr-fb-width-btn" data-width="third">1/3</button>
                    <button type="button" class="btn btn-default btn-sm dr-fb-width-btn" data-width="half">1/2</button>
                    <button type="button" class="btn btn-default btn-sm dr-fb-width-btn active btn-primary" data-width="full">Full</button>
                </div>
                <input type="hidden" id="dr-fb-f-width" value="full">
            </div>

            <div class="form-group mb12 mt10">
                <label class="dr-fb-field-label">Conditional Visibility</label>
                <p class="text-off mb8" style="font-size:11px;">Show this field ONLY if another field matches a value.</p>
                <select id="dr-fb-f-condition-field" class="form-control form-control-sm mb8">
                    <option value="0">--- No Condition ---</option>
                </select>
                <div id="dr-fb-f-condition-value-container">
                    <input type="text" id="dr-fb-f-condition-value" class="form-control form-control-sm"
                           placeholder="Target value (e.g. Yes or No)">
                </div>
            </div>

            <hr>

            <div class="d-flex gap-2">
                <button class="btn btn-primary btn-sm flex-fill" id="dr-fb-save-btn">
                    <i data-feather="save" class="icon-12 mr5"></i>Save Field
                </button>
                <button class="btn btn-danger btn-sm" id="dr-fb-delete-btn" title="Delete field">
                    <i data-feather="trash-2" class="icon-12"></i>
                </button>
            </div>
            <div id="dr-fb-panel-msg" class="mt10"></div>
        </div>

    </div><!-- /.dr-fb-layout -->
</div><!-- /#dr-fb-root -->

<script type="text/javascript">
(function () {
'use strict';

/* ── Re-apply dark class (in case AJAX loaded after body inspect) */
(function() {
    try {
        var root = document.getElementById('dr-fb-root');
        if (root && window.getComputedStyle(document.body).backgroundColor === 'rgb(28, 31, 38)') {
            root.classList.add('fb-dark');
        }
    } catch(e) {}
})();

/* ── Config ─────────────────────────────────────────────── */
var DEPT_ID     = <?php echo (int)$selected_dept_id; ?>;
var SAVE_URL    = '<?php echo site_url("daily_reporting/save_field"); ?>';
var DELETE_URL  = '<?php echo site_url("daily_reporting/delete_field"); ?>';
var REORDER_URL = '<?php echo site_url("daily_reporting/reorder_fields"); ?>';
var BUILDER_URL = '<?php echo get_uri("daily_reporting/form_builder"); ?>';
var CSRF_NAME   = '<?php echo $csrf_name; ?>';
var CSRF_HASH   = '<?php echo $csrf_hash; ?>';
var FIELDS      = <?php echo $fields_json; ?>;

/* ── Lookups ────────────────────────────────────────────── */
var WIDTH_CLASS = { full:'col-md-12', half:'col-md-6', third:'col-md-4', quarter:'col-md-3' };
var WIDTH_LABEL = { full:'Full', half:'1/2', third:'1/3', quarter:'1/4' };
var activeCardId = null;

/* ── Helpers ────────────────────────────────────────────── */
function csrf() {
    return (AppHelper && AppHelper.csrfTokenName)
        ? AppHelper.csrfTokenName + '=' + AppHelper.csrfHash
        : CSRF_NAME + '=' + CSRF_HASH;
}
function escHtml(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function featherRef() { if (typeof feather !== 'undefined') feather.replace(); }

/* ── Previews ───────────────────────────────────────────── */
function fieldPreview(type) {
    switch (type) {
        case 'textarea':    return '<textarea class="form-control form-control-sm mt5" rows="2" disabled placeholder="Text area..."></textarea>';
        case 'select':      return '<select class="form-control form-control-sm mt5" disabled><option>Select…</option></select>';
        case 'multiselect': return '<select class="form-control form-control-sm mt5" disabled multiple><option>Multiple…</option></select>';
        case 'checkbox':    return '<div class="mt5 d-flex align-items-center gap-2"><input type="checkbox" class="form-check-input" disabled><span style="font-size:11px; margin-left:6px;">Checkbox</span></div>';
        case 'radio':       return '<div class="mt5 d-flex align-items-center gap-2"><input type="radio" class="form-check-input" disabled><span style="font-size:11px; margin-left:6px;">Option</span></div>';
        case 'heading':     return '<h6 class="mt5 fw-bold mb0" style="color:var(--dr-primary);">Heading Title</h6>';
        case 'paragraph':   return '<div class="mt5 text-off" style="font-size:10px; line-height:1.2;">Static description or instructions...</div>';
        case 'date':        return '<input type="date" class="form-control form-control-sm mt5" disabled>';
        case 'number':      return '<input type="number" class="form-control form-control-sm mt5" disabled placeholder="0">';
        default:            return '<input type="text" class="form-control form-control-sm mt5" disabled placeholder="Text input…">';
    }
}

function typeBadge(type)  { return '<span class="dr-badge dr-badge-type">' + (type.charAt(0).toUpperCase()+type.slice(1)) + '</span>'; }
function widthBadge(w)    { return '<span class="dr-badge dr-badge-width">' + (WIDTH_LABEL[w] || 'Full') + '</span>'; }

/* ── Build card ─────────────────────────────────────────── */
function buildCard(f) {
    var req   = f.required == 1 ? ' <span class="text-danger">*</span>' : '';
    var width = f.column_width || 'full';
    var type  = f.field_type;
    var card  = document.createElement('div');
    card.className    = 'dr-field-card dr-item-type-' + type;
    card.dataset.id   = f.id;
    card.dataset.type = type;
    card.dataset.width= width;
    
    var bodyHtml = '';
    if (type === 'heading') {
        bodyHtml = '<h6 class="fw-bold mb0" style="color:var(--dr-primary); letter-spacing:0.3px;">' + escHtml(f.label) + '</h6>';
    } else if (type === 'paragraph') {
        bodyHtml = '<div style="font-size:11px; line-height:1.4; color:var(--text-off);">' + escHtml(f.label) + '</div>';
    } else {
        bodyHtml = '<div class="dr-card-label">' + escHtml(f.label) + req + '</div>' +
                   '<div class="dr-card-preview">' + fieldPreview(type) + '</div>';
    }

    card.innerHTML =
        '<span class="dr-drag-handle" title="Drag to reorder">&#x22EE;&#x22EE;</span>' +
        '<div class="dr-card-body">' + bodyHtml + '</div>' +
        '<div class="dr-card-actions">' + typeBadge(type) + ' ' + widthBadge(width) + '</div>';

    card.addEventListener('click', function (e) {
        if (e.target.closest('.dr-drag-handle')) return;
        openPanel(f); setActiveCard(card);
    });
    return card;
}

/* ── Canvas ─────────────────────────────────────────────── */
function setActiveCard(card) {
    document.querySelectorAll('.dr-field-card').forEach(function(c){ c.classList.remove('active'); });
    if (card) card.classList.add('active');
}
function refreshEmpty() {
    var e = document.getElementById('dr-fb-empty');
    if (e) e.style.display = document.getElementById('dr-fb-canvas').children.length === 0 ? '' : 'none';
}
function renderCanvas() {
    var canvas = document.getElementById('dr-fb-canvas');
    canvas.innerHTML = '';
    FIELDS.forEach(function(f){ canvas.appendChild(buildCard(f)); });
    refreshEmpty(); featherRef();
}

/* ── Panel ──────────────────────────────────────────────── */
function openPanel(f) {
    var realId = (f.id === 'draft' ? '' : (f.id || ''));
    document.getElementById('dr-fb-field-id').value    = realId;
    document.getElementById('dr-fb-f-label').value     = f.label || '';
    document.getElementById('dr-fb-f-type').value      = f.field_type || 'text';
    document.getElementById('dr-fb-f-options').value   = f.options || '';
    document.getElementById('dr-fb-f-placeholder').value = f.placeholder || '';
    document.getElementById('dr-fb-f-default').value   = f.default_value || '';
    document.getElementById('dr-fb-f-help').value      = f.help_text || '';
    document.getElementById('dr-fb-f-required').checked= (f.required == 1);
    
    // Condition handling
    var condFieldSelect = document.getElementById('dr-fb-f-condition-field');
    condFieldSelect.innerHTML = '<option value="0">--- No Condition ---</option>';
    
    // Filter: only select, radio, checkbox can be triggers
    var allowedTriggers = ['select', 'radio', 'checkbox'];
    
    document.querySelectorAll('#dr-fb-canvas .dr-field-card').forEach(function(card){
        var cid = card.dataset.id;
        var ctype = card.dataset.type;
        if (cid && cid != f.id && allowedTriggers.indexOf(ctype) !== -1) {
            var clabel = card.querySelector('.dr-card-label').textContent;
            var opt = document.createElement('option');
            opt.value = cid;
            opt.textContent = clabel;
            if (f.condition_field_id == cid) opt.selected = true;
            condFieldSelect.appendChild(opt);
        }
    });
    
    updateConditionValueField(f.condition_field_id, f.condition_value);

    panelMsg('', '');
    var w = f.column_width || 'full';
    document.getElementById('dr-fb-f-width').value = w;
    document.querySelectorAll('.dr-fb-width-btn').forEach(function(b) {
        var on = b.dataset.width === w;
        b.classList.toggle('btn-primary', on);
        b.classList.toggle('btn-default', !on);
        b.classList.toggle('active', on);
    });
    toggleOptions(f.field_type);
    document.getElementById('dr-fb-settings').style.display = '';
    featherRef(); activeCardId = f.id;
}

function updateConditionValueField(triggerId, selectedValue) {
    var container = document.getElementById('dr-fb-f-condition-value-container');
    if (!triggerId || triggerId == "0") {
        container.innerHTML = '<input type="text" id="dr-fb-f-condition-value" class="form-control form-control-sm" placeholder="Target value" disabled>';
        return;
    }

    var triggerField = FIELDS.find(function(f){ return f.id == triggerId; });
    if (triggerField && triggerField.options) {
        var options = triggerField.options.split('\n');
        var html = '<select id="dr-fb-f-condition-value" class="form-control form-control-sm">';
        html += '<option value="">--- Select Value ---</option>';
        options.forEach(function(opt) {
            opt = opt.trim();
            if (opt) {
                var sel = (opt === selectedValue) ? 'selected' : '';
                html += '<option value="' + opt + '" ' + sel + '>' + opt + '</option>';
            }
        });
        html += '</select>';
        container.innerHTML = html;
    } else {
        container.innerHTML = '<input type="text" id="dr-fb-f-condition-value" class="form-control form-control-sm" placeholder="Target value" value="' + (selectedValue || '') + '">';
    }
}
function closePanel() {
    $('#dr-fb-canvas .dr-field-draft').remove();
    document.getElementById('dr-fb-settings').style.display = 'none';
    setActiveCard(null); activeCardId = null;
    refreshEmpty();
}
function toggleOptions(type) {
    var hasOpts = ['select','checkbox','radio','multiselect'].indexOf(type) !== -1;
    var hasPlaceholder = ['text','number','textarea','email','date'].indexOf(type) !== -1;
    var hasDefault = ['text','number','textarea','email','date','select','multiselect'].indexOf(type) !== -1;
    var isStatic = ['heading','paragraph'].indexOf(type) !== -1;

    document.getElementById('dr-fb-options-group').style.display = hasOpts ? '' : 'none';
    document.getElementById('dr-fb-placeholder-group').style.display = hasPlaceholder ? '' : 'none';
    document.getElementById('dr-fb-default-group').style.display = hasDefault ? '' : 'none';
    document.getElementById('dr-fb-required-group').style.display = isStatic ? 'none' : '';
    
    var labelEl = document.querySelector('label[for="dr-fb-f-label"]');
    if (labelEl) labelEl.textContent = isStatic ? 'Text Content' : 'Label *';
}
function panelMsg(msg, cls) {
    var el = document.getElementById('dr-fb-panel-msg');
    el.className = 'mt10' + (cls ? ' msg-' + cls : '');
    el.textContent = msg;
}
function setSaveStatus(msg) {
    var el = document.getElementById('dr-fb-save-status');
    if (el) { el.textContent = msg; setTimeout(function(){ el.textContent=''; }, 2500); }
}

/* ── Save field ─────────────────────────────────────────── */
function saveField(id, onSuccess) {
    var label    = document.getElementById('dr-fb-f-label').value.trim();
    var type     = document.getElementById('dr-fb-f-type').value;
    var options  = document.getElementById('dr-fb-f-options').value;
    var placeholder = document.getElementById('dr-fb-f-placeholder').value;
    var defVal      = document.getElementById('dr-fb-f-default').value;
    var help        = document.getElementById('dr-fb-f-help').value;
    var required = document.getElementById('dr-fb-f-required').checked ? 1 : 0;
    var width    = document.getElementById('dr-fb-f-width').value || 'full';
    
    var condField = document.getElementById('dr-fb-f-condition-field').value;
    var condValue = document.getElementById('dr-fb-f-condition-value').value.trim();

    if (!label) { panelMsg('Label is required.', 'error'); return; }
    var data = csrf()
        + '&department_id=' + DEPT_ID
        + '&label='         + encodeURIComponent(label)
        + '&field_type='    + encodeURIComponent(type)
        + '&options='       + encodeURIComponent(options)
        + '&placeholder='   + encodeURIComponent(placeholder)
        + '&default_value=' + encodeURIComponent(defVal)
        + '&help_text='     + encodeURIComponent(help)
        + '&required='      + required
        + '&column_width='  + encodeURIComponent(width)
        + '&condition_field_id=' + condField
        + '&condition_value='    + encodeURIComponent(condValue);
    if (id) {
        data += '&id=' + id;
    } else {
        data += '&sort=' + document.querySelectorAll('#dr-fb-canvas .dr-field-card').length;
    }
    $.ajax({ url: SAVE_URL, type:'POST', dataType:'json', data:data,
        success: function(res) {
            if (res.success) {
                panelMsg('Saved!', 'success');
                setSaveStatus('Saved \u2713');
                
                if (!id && res.id) {
                    // Update the draft card with the real ID so saveOrder can use it
                    var draftCard = document.querySelector('#dr-fb-canvas .dr-field-draft');
                    if (draftCard) {
                        draftCard.dataset.id = res.id;
                        draftCard.classList.remove('dr-field-draft');
                        draftCard.style.opacity = '1';
                    }
                    // Now save the visual order (which includes the newly saved card in its dropped position)
                    saveOrder(function(){ if (onSuccess) onSuccess(); });
                } else {
                    if (onSuccess) onSuccess();
                }
            } else {
                panelMsg('Save failed.', 'error');
            }
        }
    });
}

/* ── Reorder ────────────────────────────────────────────── */
function saveOrder(callback) {
    var data = csrf();
    document.querySelectorAll('#dr-fb-canvas .dr-field-card').forEach(function(c,i){
        data += '&order[' + i + ']=' + c.dataset.id;
    });
    $.ajax({ url:REORDER_URL, type:'POST', dataType:'json', data:data,
        success: function(){
            setSaveStatus('Order saved \u2713');
            if (callback) callback();
        }
    });
}

/* ── Navigation ─────────────────────────────────────────── */
function goBackToList() {
    appLoader.show();
    $.ajax({ url:BUILDER_URL, data:{ ajax_tab:1 },
        success: function(html){ appLoader.hide(); $('#dr-builder-section').html(html); }
    });
}

function reloadBuilder(deptId) {
    appLoader.show();
    $.ajax({ url:BUILDER_URL, data:{ dept_id: deptId || DEPT_ID, ajax_tab:1 },
        success: function(html){ appLoader.hide(); $('#dr-builder-section').html(html); }
    });
}

/* ── SortableJS ─────────────────────────────────────────── */
function initSortable() {
    var canvas  = document.getElementById('dr-fb-canvas');
    var palette = document.getElementById('dr-fb-palette');

    Sortable.create(palette, {
        group: { name:'fb', pull:'clone', put:false },
        animation:160, sort:false, ghostClass:'sortable-ghost'
    });

    Sortable.create(canvas, {
        group: { name:'fb', put:true },
        animation:160, handle:'.dr-drag-handle',
        ghostClass:'sortable-ghost', dragClass:'sortable-drag',
        onAdd: function(evt) {
            var el = evt.item;
            if (el.classList.contains('dr-palette-item')) {
                var type = el.dataset.type;
                var label = (type === 'heading' ? 'New Heading' : (type === 'paragraph' ? 'New Description' : ('New ' + type.charAt(0).toUpperCase() + type.slice(1))));
                var cardNode = buildCard({ id: 'draft', label: label, field_type: type, column_width: 'full' });
                cardNode.classList.add('dr-field-draft');
                cardNode.style.opacity = '0.5';
                $(el).replaceWith(cardNode);
                setActiveCard(cardNode);
                openPanel({ id: '', label: label, field_type: type, column_width: 'full' });
                refreshEmpty();
            } else {
                el.remove();
                refreshEmpty();
            }
        },
        onEnd: function(){ saveOrder(); }
    });
}

/* ── Bind direct clicks on palette items (useCapture=true runs BEFORE Rise's handlers) */
function bindPaletteClicks() {
    document.querySelectorAll('#dr-fb-palette .dr-palette-item').forEach(function(item) {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();

            var type = item.dataset.type;
            var label = (type === 'heading' ? 'New Heading' : (type === 'paragraph' ? 'New Description' : ('New ' + type.charAt(0).toUpperCase() + type.slice(1))));

            // Remove any existing unsaved drafts
            document.querySelectorAll('#dr-fb-canvas .dr-field-draft').forEach(function(d){ d.remove(); });

            var cardNode = buildCard({ id: 'draft', label: label, field_type: type, column_width: 'full' });
            cardNode.classList.add('dr-field-draft');
            cardNode.style.opacity = '0.6';

            document.getElementById('dr-fb-canvas').appendChild(cardNode);
            setActiveCard(cardNode);
            openPanel({ id: '', label: label, field_type: type, column_width: 'full' });
            refreshEmpty();

            var canvWrap = document.querySelector('.dr-fb-canvas-wrap');
            if (canvWrap) canvWrap.scrollTop = canvWrap.scrollHeight;
        }, true); /* useCapture=true: runs BEFORE Rise's handlers */
    });
}

/* ── Events ─────────────────────────────────────────────── */
featherRef();
renderCanvas();
initSortable();
bindPaletteClicks();

$(document).off('click', '#dr-fb-back').on('click', '#dr-fb-back', function(){ goBackToList(); });
$(document).off('click', '#dr-fb-close-panel').on('click', '#dr-fb-close-panel', closePanel);
$(document).off('change', '#dr-fb-f-type').on('change', '#dr-fb-f-type', function(){ toggleOptions(this.value); });

$(document).off('change', '#dr-fb-f-condition-field').on('change', '#dr-fb-f-condition-field', function(){
    updateConditionValueField(this.value, '');
});

$(document).off('click', '.dr-fb-width-btn').on('click', '.dr-fb-width-btn', function(){
    var w = $(this).data('width');
    var input = document.getElementById('dr-fb-f-width');
    if (input) input.value = w;
    $('.dr-fb-width-btn').removeClass('btn-primary active').addClass('btn-default');
    $(this).removeClass('btn-default').addClass('btn-primary active');
});

$(document).off('click', '#dr-fb-save-btn').on('click', '#dr-fb-save-btn', function(){
    saveField($('#dr-fb-field-id').val(), function(){ reloadBuilder(); });
});

$(document).off('click', '#dr-fb-delete-btn').on('click', '#dr-fb-delete-btn', function(){
    var id = $('#dr-fb-field-id').val();
    if (!id) { closePanel(); return; }
    if (!confirm('<?php echo app_lang("confirm_delete"); ?>')) return;
    appLoader.show();
    $.ajax({ url:DELETE_URL, type:'POST', dataType:'json', data: csrf()+'&id='+id,
        success: function(res){
            appLoader.hide();
            if (res.success){ appAlert.success(res.message); closePanel(); reloadBuilder(); }
            else appAlert.error(res.message);
        }
    });
});

})();
</script>
