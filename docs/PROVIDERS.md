# Styble AI — Provider setup (Phase 0)

Default mode is **Mock** (no API key). Switch to **BYOK** under **Settings → Styble AI**.

## Development (free tiers)

### Google Gemini

1. Create a key at [Google AI Studio](https://aistudio.google.com/apikey)
2. Settings: Mode = BYOK, Provider = Gemini, Model = `gemini-2.0-flash`
3. Paste API key → Save

Uses Gemini’s OpenAI-compatible endpoint:
`https://generativelanguage.googleapis.com/v1beta/openai/chat/completions`

### Groq

1. Key from [console.groq.com](https://console.groq.com/)
2. Provider = Groq, Model e.g. `llama-3.1-8b-instant`

Endpoint: `https://api.groq.com/openai/v1/chat/completions`

## Multi-model: OpenRouter

1. Key from [openrouter.ai](https://openrouter.ai/)
2. Provider = OpenRouter
3. Model e.g. `google/gemini-2.0-flash-001` or `openai/gpt-4o-mini`

## Production

- **BYOK (default):** site owner’s Gemini / OpenAI / Groq / OpenRouter key
- **Managed:** planned for a later phase (paid Styble proxy)

## Mock mode

Always available for CI and local demos. `POST /styble-ai/v1/content` returns fixture JSON without calling a network provider.
