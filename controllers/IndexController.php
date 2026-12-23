<?php

class ArchiveChatbot_IndexController extends Omeka_Controller_AbstractActionController
{
    public function askAction()
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (class_exists('Zend_Layout', false) && Zend_Layout::getMvcInstance()) {
            Zend_Layout::getMvcInstance()->disableLayout();
        }

        $this->_helper->viewRenderer->setNoRender(true);
        $this->getResponse()->clearHeaders();
        $this->getResponse()->setHeader('Content-Type', 'application/json; charset=utf-8', true);

        if (!$this->getRequest()->isPost()) {
            $this->getResponse()->setHttpResponseCode(405);
            header('Content-Type: application/json; charset=utf-8', true);
            echo json_encode(array('error' => 'Method not allowed.'), JSON_UNESCAPED_UNICODE);
            exit;
        }

        $session = new Zend_Session_Namespace('ArchiveChatbot');
        $now = time();
        if (isset($session->last_request) && ($now - $session->last_request) < 2) {
            $this->getResponse()->setHttpResponseCode(429);
            header('Content-Type: application/json; charset=utf-8', true);
            echo json_encode(array('error' => 'Please wait a few seconds before sending another question.'), JSON_UNESCAPED_UNICODE);
            exit;
        }
        $session->last_request = $now;

        $rawBody = $this->getRequest()->getRawBody();
        $data = json_decode($rawBody, true);
        $question = isset($data['question']) ? trim(strip_tags($data['question'])) : '';
        $history = isset($data['history']) && is_array($data['history']) ? $data['history'] : array();

        if ($question === '' || mb_strlen($question) > 600) {
            $this->getResponse()->setHttpResponseCode(400);
            header('Content-Type: application/json; charset=utf-8', true);
            echo json_encode(array('error' => 'Invalid or overly long question.'), JSON_UNESCAPED_UNICODE);
            exit;
        }

        try {
            $searchResult = $this->_searchArchiveItems($question);
            $answer = $this->_queryLlm($question, $searchResult['context'], $history);

            $payloadOut = json_encode(array(
                'answer' => $answer,
                'sources' => $searchResult['sources']
            ), JSON_UNESCAPED_UNICODE);

            $this->getResponse()->clearAllHeaders();
            $this->getResponse()->setHttpResponseCode(200);
            header('Content-Type: application/json; charset=utf-8', true);
            echo $payloadOut;
            exit;
        } catch (Exception $e) {
            $this->getResponse()->clearAllHeaders();
            $this->getResponse()->setHttpResponseCode(500);
            header('Content-Type: application/json; charset=utf-8', true);
            echo json_encode(array('error' => 'Server error: ' . $e->getMessage()), JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    /**
     * Build a clean full URL for an item page without duplicating base path segments.
     */
    protected function _buildItemUrl($item)
    {
        $rawUrl = trim((string) record_url($item, 'show'));

        if (preg_match('#^https?://#i', $rawUrl)) {
            $parsed = parse_url($rawUrl);
            $path = isset($parsed['path']) ? $parsed['path'] : '/';
            $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
            $scheme = isset($parsed['scheme']) ? $parsed['scheme'] : 'http';
            $host = isset($parsed['host']) ? $parsed['host'] : ($_SERVER['HTTP_HOST'] ?? 'localhost');
            $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';
        } else {
            $path = $rawUrl !== '' ? $rawUrl : '/items/show/' . $item->id;
            $query = '';
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $port = '';
        }

        $basePath = defined('WEB_ROOT') ? rtrim((string) WEB_ROOT, '/') : '';
        if ($basePath !== '' && $basePath !== '/') {
            $escapedBase = preg_quote($basePath, '#');
            $path = preg_replace('#^(?:' . $escapedBase . ')+(?=/|$)#i', $basePath, $path);
        }

        if ($path === '' || $path[0] !== '/') {
            $path = '/' . $path;
        }

        return $scheme . '://' . $host . $port . $path . $query;
    }

    /**
     * Search public Omeka Classic items with lightweight Persian/English stop-word filtering.
     */
    protected function _searchArchiveItems($query)
    {
        $stopWords = array(
            'چه', 'چیست', 'کدام', 'است', 'هست', 'در', 'با', 'به', 'از', 'را', 'این', 'آن', 'یک',
            'برای', 'درباره', 'مورد', 'لطفاً', 'بگو', 'معرفی', 'کن', 'دارید', 'دارد', 'های', 'ها', 'می', 'شود',
            'what', 'is', 'are', 'the', 'of', 'in', 'to', 'for', 'about', 'a', 'an', 'tell', 'me'
        );
        $clean = str_replace(array('؟', '?', '!', '.', ',', '،', '؛', ':', '(', ')', '«', '»', '"', "'"), ' ', $query);
        $words = preg_split('/\s+/u', trim($clean));
        $keywords = array();
        foreach ($words as $w) {
            $lower = mb_strtolower($w);
            if (mb_strlen($lower) > 1 && !in_array($lower, $stopWords)) {
                $keywords[] = $w;
            }
        }

        $searchQuery = !empty($keywords) ? implode(' ', $keywords) : $query;
        $itemTable = get_db()->getTable('Item');
        $items = $itemTable->findBy(array(
            'search' => $searchQuery,
            'public' => true,
        ), 6);

        if (empty($items) && count($keywords) > 1) {
            foreach ($keywords as $kw) {
                $items = $itemTable->findBy(array(
                    'search' => $kw,
                    'public' => true,
                ), 5);
                if (!empty($items)) {
                    break;
                }
            }
        }

        if (empty($items)) {
            return array(
                'context' => 'No directly matching documents found in the archive.',
                'sources' => array()
            );
        }

        $chunks = array();
        $sources = array();

        foreach ($items as $item) {
            $title = metadata($item, array('Dublin Core', 'Title'), array('no_escape' => true)) ?: 'Untitled';
            $desc  = metadata($item, array('Dublin Core', 'Description'), array('no_escape' => true)) ?: '';
            $subj  = metadata($item, array('Dublin Core', 'Subject'), array('all' => true, 'no_escape' => true));
            $creator = metadata($item, array('Dublin Core', 'Creator'), array('all' => true, 'no_escape' => true));
            $date  = metadata($item, array('Dublin Core', 'Date'), array('no_escape' => true)) ?: '';
            $url   = $this->_buildItemUrl($item);

            $pdfText = '';
            try {
                $pdfText = metadata($item, array('Item Type Metadata', 'Text'), array('no_escape' => true)) ?: '';
                if (mb_strlen($pdfText) > 1200) {
                    $pdfText = mb_substr($pdfText, 0, 1200) . '...';
                }
            } catch (Exception $e) {
                $pdfText = '';
            }

            $subjectStr = is_array($subj) ? implode(', ', $subj) : '';
            $creatorStr = is_array($creator) ? implode(', ', $creator) : '';

            $entry = "Title: {$title}\nCreator: {$creatorStr}\nDate: {$date}\nSubjects: {$subjectStr}\nDescription: {$desc}\nDocument URL: {$url}";
            if ($pdfText !== '') {
                $entry .= "\nExcerpt: {$pdfText}";
            }
            $chunks[] = $entry;

            $sources[] = array(
                'title' => $title,
                'url' => $url
            );
        }

        return array(
            'context' => implode("\n---\n", $chunks),
            'sources' => $sources
        );
    }

    /**
     * Send retrieval-augmented prompt to an OpenAI-compatible chat completions endpoint.
     */
    protected function _queryLlm($question, $context, $history)
    {
        $apiUrl = trim((string) get_option('archive_chatbot_api_url'));
        $apiUrl = preg_replace('/[\x00-\x1F\x7F\s]+/u', '', $apiUrl);

        if ($apiUrl === '' || !preg_match('#^https?://#i', $apiUrl)) {
            $apiUrl = 'https://api.openai.com/v1/chat/completions';
        } elseif (preg_match('#^https?://api\.gapgpt\.ir/v1/?$#i', $apiUrl)) {
            $apiUrl = 'https://api.gapgpt.ir/v1/chat/completions';
        }

        $apiKey = trim((string) get_option('archive_chatbot_api_key'));
        $model  = trim((string) get_option('archive_chatbot_model'));
        $sysPrompt = (string) get_option('archive_chatbot_system_prompt');

        if ($model === '') {
            $model = 'gpt-4o-mini';
        }

        if (empty($apiKey)) {
            return 'Configuration error: API key is not set in plugin settings.';
        }

        if ($sysPrompt !== '') {
            $sysPrompt .= "\nWhen citing a document, copy the exact Document URL without modifying or duplicating prefixes.";
        }

        $messages = array(
            array('role' => 'system', 'content' => $sysPrompt)
        );

        $recentHistory = array_slice($history, -4);
        foreach ($recentHistory as $msg) {
            if (isset($msg['role'], $msg['content']) && in_array($msg['role'], array('user', 'assistant'))) {
                $messages[] = array(
                    'role' => $msg['role'],
                    'content' => mb_substr(trim((string) $msg['content']), 0, 1000)
                );
            }
        }

        $messages[] = array(
            'role' => 'user',
            'content' => "Retrieved archive documents:\n{$context}\n\nUser question:\n{$question}"
        );

        $payload = array(
            'model' => $model,
            'temperature' => 0.2,
            'messages' => $messages
        );

        $curlOptions = array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT => 35,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
            ),
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        );

        $ch = curl_init($apiUrl);
        curl_setopt_array($ch, $curlOptions);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            return 'cURL connection error: ' . $curlError;
        }

        if ($httpCode === 402) {
            return 'Insufficient AI account balance; please top up your provider account.';
        }

        if ($httpCode >= 400) {
            return 'HTTP error ' . $httpCode . ': ' . $response;
        }

        $decoded = json_decode($response, true);
        if (isset($decoded['choices'][0]['message']['content'])) {
            return $decoded['choices'][0]['message']['content'];
        }

        return 'No valid response was received from the model.';
    }
}
