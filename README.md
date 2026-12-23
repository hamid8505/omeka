[Uploading README.md…]()
# Archive Chatbot (Omeka Classic Plugin)

A lightweight Retrieval-Augmented Generation (RAG) chatbot plugin for **Omeka Classic** that searches public archive items and answers questions using any OpenAI-compatible Chat Completions API (OpenAI, GapGPT, OpenRouter, local gateways, etc.).

## Features
- Searches public Omeka Classic items (Dublin Core metadata + optional `Item Type Metadata` text excerpts).
- Preserves the user's question language for responses while keeping system labels and errors in English.
- Normalizes item URLs to prevent duplicated base-path segments (e.g., `/omeka/omeka/...`).
- Admin configuration panel for API endpoint, API key, model, widget title, welcome message, accent color, and system prompt.
- Session-based rate limiting and input length validation.

## Installation
1. Copy the `ArchiveChatbot` folder into `plugins/` of your Omeka Classic installation.
2. Go to **Admin > Plugins** and click **Install** next to **Archive Chatbot**.
3. Click **Configure**, set your API endpoint URL, API key, and model, then save.

## License
GPLv3 — see [LICENSE](LICENSE).
