<?php

class ArchiveChatbotPlugin extends Omeka_Plugin_AbstractPlugin
{
    protected $_hooks = array(
        'install',
        'uninstall',
        'config_form',
        'config',
        'public_footer',
    );

    public function hookInstall()
    {
        set_option('archive_chatbot_api_url', 'https://api.openai.com/v1/chat/completions');
        set_option('archive_chatbot_api_key', '');
        set_option('archive_chatbot_model', 'gpt-4o-mini');
        set_option('archive_chatbot_title', 'Archive Assistant');
        set_option('archive_chatbot_welcome', 'Hello! Ask me anything about the documents, books, and items in this archive.');
        set_option('archive_chatbot_accent_color', '#1e3a8a');
        set_option('archive_chatbot_system_prompt', 'You are a research assistant and smart guide for this digital archive. Write accurate, clear responses strictly grounded in the provided archive documents. Always preserve the exact document URL when referencing a source. If the answer is not in the documents, state honestly that no matching item was found. Respond in the same language as the user question (default to Persian if ambiguous).');
    }

    public function hookUninstall()
    {
        delete_option('archive_chatbot_api_url');
        delete_option('archive_chatbot_api_key');
        delete_option('archive_chatbot_model');
        delete_option('archive_chatbot_title');
        delete_option('archive_chatbot_welcome');
        delete_option('archive_chatbot_accent_color');
        delete_option('archive_chatbot_system_prompt');
    }

    public function hookConfigForm()
    {
        include 'views/admin/plugins/archive-chatbot-config-form.php';
    }

    public function hookConfig($args)
    {
        $post = isset($args['post']) && is_array($args['post']) ? $args['post'] : array();

        if (isset($post['archive_chatbot_api_url'])) {
            set_option('archive_chatbot_api_url', trim((string) $post['archive_chatbot_api_url']));
        }
        if (!empty($post['archive_chatbot_api_key'])) {
            set_option('archive_chatbot_api_key', trim((string) $post['archive_chatbot_api_key']));
        }
        if (isset($post['archive_chatbot_model'])) {
            set_option('archive_chatbot_model', trim((string) $post['archive_chatbot_model']));
        }
        if (isset($post['archive_chatbot_title'])) {
            set_option('archive_chatbot_title', trim((string) $post['archive_chatbot_title']));
        }
        if (isset($post['archive_chatbot_welcome'])) {
            set_option('archive_chatbot_welcome', trim((string) $post['archive_chatbot_welcome']));
        }
        if (isset($post['archive_chatbot_accent_color'])) {
            set_option('archive_chatbot_accent_color', trim((string) $post['archive_chatbot_accent_color']));
        }
        if (isset($post['archive_chatbot_system_prompt'])) {
            set_option('archive_chatbot_system_prompt', trim((string) $post['archive_chatbot_system_prompt']));
        }
    }

    public function hookPublicFooter()
    {
        if (get_option('archive_chatbot_api_key')) {
            echo get_view()->partial('common/chatbot-widget.php');
        }
    }
}
