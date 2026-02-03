console.log('Site Ads admin JS loaded');

function sabGenerateIndexNowKey(length) {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-';
  const charsLength = chars.length;
  let result = '';

  if (window.crypto && window.crypto.getRandomValues) {
    const array = new Uint32Array(length);
    window.crypto.getRandomValues(array);
    for (let i = 0; i < length; i += 1) {
      result += chars[array[i] % charsLength];
    }
    return result;
  }

  for (let i = 0; i < length; i += 1) {
    result += chars[Math.floor(Math.random() * charsLength)];
  }

  return result;
}

document.addEventListener('DOMContentLoaded', () => {
  const keyInput = document.getElementById('sab_indexnow_key');
  const generateButton = document.getElementById('sab_indexnow_generate_key');
  const testButton = document.getElementById('sab_indexnow_test_key');
  const testStatus = document.getElementById('sab_indexnow_test_status');
  const keyContainer = document.querySelector('.sab-indexnow-key-test');

  if (keyInput && generateButton) {
    generateButton.addEventListener('click', () => {
      const length = parseInt(generateButton.dataset.length || '32', 10);
      const key = sabGenerateIndexNowKey(Number.isNaN(length) ? 32 : length);
      keyInput.value = key;
      keyInput.dispatchEvent(new Event('change'));
    });
  }

  if (testButton && testStatus && keyContainer) {
    testButton.addEventListener('click', async () => {
      const key = keyContainer.dataset.key || '';
      const url = keyContainer.dataset.url || '';

      if (!key || !url) {
        testStatus.textContent = 'Set a key and save settings first.';
        testStatus.className = 'sab-status sab-status--error';
        return;
      }

      testStatus.textContent = 'Testing...';
      testStatus.className = 'sab-status';

      try {
        const response = await fetch(url, { cache: 'no-store' });
        const text = await response.text();

        if (!response.ok) {
          testStatus.textContent = `Error ${response.status}`;
          testStatus.className = 'sab-status sab-status--error';
          return;
        }

        if (text.trim() !== key) {
          testStatus.textContent = 'Response does not match key.';
          testStatus.className = 'sab-status sab-status--error';
          return;
        }

        testStatus.textContent = 'OK';
        testStatus.className = 'sab-status sab-status--success';
      } catch (error) {
        testStatus.textContent = 'Request failed.';
        testStatus.className = 'sab-status sab-status--error';
      }
    });
  }
});
