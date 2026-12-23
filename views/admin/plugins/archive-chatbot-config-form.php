<?php
$apiUrl = get_option('archive_chatbot_api_url') ?: 'https://api.openai.com/v1/chat/completions';
$apiKey = get_option('archive_chatbot_api_key') ?: '';
$model = get_option('archive_chatbot_model') ?: 'gpt-4o-mini';
$title = get_option('archive_chatbot_title') ?: 'Archive Assistant';
$welcome = get_option('archive_chatbot_welcome') ?: 'Hello! Ask me anything about the documents, books, and items in this archive.';
$accentColor = get_option('archive_chatbot_accent_color') ?: '#1e3a8a';
$systemPrompt = get_option('archive_chatbot_system_prompt') ?: '';
?>
<div class="field">
    <div class="two columns alpha">
        <label for="archive_chatbot_api_url"><?php echo __('API Endpoint URL'); ?></label>
    </div>
    <div class="inputs omega five columns">
        <input type="text" name="archive_chatbot_api_url" id="archive_chatbot_api_url" value="<?php echo html_escape($apiUrl); ?>" class="textinput" />
        <p class="explanation"><?php echo __('OpenAI-compatible chat completions endpoint (e.g., https://api.openai.com/v1/chat/completions or https://api.gapgpt.ir/v1/chat/completions).'); ?></p>
    </div>
</div>
<div class="field">
    <div class="two columns alpha">
        <label for="archive_chatbot_api_key"><?php echo __('API Key'); ?></label>
    </div>
    <div class="inputs omega five columns">
        <input type="password" name="archive_chatbot_api_key" id="archive_chatbot_api_key" value="" autocomplete="new-password" class="textinput" />
        <p class="explanation"><?php echo __('Leave blank to keep the existing saved API key.'); ?><?php if ($apiKey !== ''): ?> <?php echo __('(Saved)'); ?><?php endif; ?></p>
    </div>
</div>
<div class="field">
    <div class="two columns alpha">
        <label for="archive_chatbot_model"><?php echo __('Model'); ?></label>
    </div>
    <div class="inputs omega five columns">
        <input type="text" name="archive_chatbot_model" id="archive_chatbot_model" value="<?php echo html_escape($model); ?>" class="textinput" />
    </div>
</div>
<div class="field">
    <div class="two columns alpha">
        <label for="archive_chatbot_title"><?php echo __('Widget Title'); ?></label>
    </div>
    <div class="inputs omega five columns">
        <input type="text" name="archive_chatbot_title" id="archive_chatbot_title" value="<?php echo html_escape($title); ?>" class="textinput" />
    </div>
</div>
<div class="field">
    <div class="two columns alpha">
        <label for="archive_chatbot_welcome"><?php echo __('Welcome Message'); ?></label>
    </div>
    <div class="inputs omega five columns">
        <input type="text" name="archive_chatbot_welcome" id="archive_chatbot_welcome" value="<?php echo html_escape($welcome); ?>" class="textinput" />
    </div>
</div>
<div class="field">
    <div class="two columns alpha">
        <label for="archive_chatbot_accent_color"><?php echo __('Accent Color'); ?></label>
    </div>
    <div class="inputs omega five columns">
        <input type="text" name="archive_chatbot_accent_color" id="archive_chatbot_accent_color" value="<?php echo html_escape($accentColor); ?>" class="textinput" />
    </div>
</div>
<div class="field">
    <div class="two columns alpha">
        <label for="archive_chatbot_system_prompt"><?php echo __('System Prompt'); ?></label>
    </div>
    <div class="inputs omega five columns">
        <textarea name="archive_chatbot_system_prompt" id="archive_chatbot_system_prompt" rows="5" class="textinput"><?php echo html_escape($systemPrompt); ?></textarea>
    </div>
</div>
