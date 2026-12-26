export function sleep(ms) {
    return new Promise((resolve) => setTimeout(resolve, ms));
}

export async function waitUntil(check, { timeoutMs = 8000, intervalMs = 400 } = {}) {
    const started = Date.now();

    while (Date.now() - started < timeoutMs) {
        if (await check()) {
            return true;
        }

        await sleep(intervalMs);
    }

    return false;
}
