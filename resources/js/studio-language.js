let messages;

export function studioText(key) {
    messages ??= JSON.parse(globalThis.document?.getElementById('studio-messages')?.textContent || '{}');
    return messages[key] ?? key;
}
