"""HTTP checks for the standalone PHP labs; requires PHP 8+."""
from datetime import datetime, timedelta, timezone
from pathlib import Path
import re
import shutil
import socket
import subprocess
import time
import unittest
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode
from urllib.request import Request, urlopen

ROOT = Path(__file__).resolve().parents[1]


class PhpLabs(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        php = shutil.which('php')
        if not php:
            raise RuntimeError('PHP 8+ is required: install PHP and rerun python3 tests/php_labs.py')
        for lab in ('lab-08', 'lab-09'):
            for path in (ROOT / lab).glob('*.php'):
                subprocess.run([php, '-l', str(path)], check=True, capture_output=True)
        with socket.socket() as listener:
            listener.bind(('127.0.0.1', 0))
            port = listener.getsockname()[1]
        cls.origin = f'http://127.0.0.1:{port}'
        cls.server = subprocess.Popen(
            [php, '-d', 'display_errors=1', '-S', f'127.0.0.1:{port}', '-t', str(ROOT)],
            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
        )
        cls.addClassCleanup(cls.stop_server)
        for _ in range(100):
            if cls.server.poll() is not None:
                raise RuntimeError('PHP server stopped during startup')
            try:
                with urlopen(cls.origin + '/lab-08/index.php', timeout=1):
                    return
            except (URLError, TimeoutError):
                time.sleep(0.05)
        raise RuntimeError('PHP server did not start')

    @classmethod
    def stop_server(cls):
        cls.server.terminate()
        try:
            cls.server.wait(timeout=5)
        except subprocess.TimeoutExpired:
            cls.server.kill()
            cls.server.wait()

    def request(self, path, data=None):
        request = Request(self.origin + path, data=None if data is None else urlencode(data).encode())
        try:
            response = urlopen(request, timeout=5)
        except HTTPError as error:
            response = error
        with response:
            text = response.read().decode('utf-8')
            self.assertNotRegex(text, r'(?:Warning|Fatal error|Parse error):')
            return response.status, text, response.headers

    def payload(self):
        return dict(name='Михаил', email='reader@example.com', message='Обсудим Фрирен?\nВ пятницу.', topic='book')

    def test_forms_and_moscow_time(self):
        for lab in ('08', '09'):
            with self.subTest(lab=lab):
                status, html, _ = self.request(f'/lab-{lab}/index.php')
                self.assertEqual(status, 200)
                self.assertIn('method="post"', html)
                for name in ('name', 'email', 'message'):
                    self.assertRegex(html, rf'name="{name}"[^>]*\brequired\b')
                value = re.search(r'<time datetime="([^"]+)"', html).group(1)
                instant = datetime.fromisoformat(value)
                self.assertEqual(instant.utcoffset(), timedelta(hours=3))
                self.assertLess(abs((datetime.now(timezone.utc) - instant).total_seconds()), 10)

    def test_post_renders_values_as_text(self):
        for lab in ('08', '09'):
            data = self.payload()
            data.update(name='<script>alert(1)</script>', message='<img src=x onerror=alert(1)>\nВторая строка')
            status, html, headers = self.request(f'/lab-{lab}/handler.php', data)
            self.assertEqual(status, 200)
            self.assertIn('&lt;script&gt;', html)
            self.assertIn('&lt;img', html)
            self.assertNotIn('<img src=x', html)
            self.assertNotIn('<script>alert', html)
            self.assertIn('reader@example.com', html)
            self.assertIn('\nВторая строка', html)
            self.assertEqual(headers['Cache-Control'], 'no-store')

    def test_empty_invalid_email_and_array_fields(self):
        for lab in ('08', '09'):
            for key in ('name', 'email', 'message'):
                for value in ('', '   '):
                    with self.subTest(lab=lab, key=key, value=value):
                        data = self.payload()
                        data[key] = value
                        self.assertEqual(self.request(f'/lab-{lab}/handler.php', data)[0], 422)
                data = self.payload()
                del data[key]
                data[key + '[]'] = 'array value'
                self.assertIn(self.request(f'/lab-{lab}/handler.php', data)[0], (400, 422))
            data = self.payload()
            data['email'] = 'not-an-email'
            self.assertEqual(self.request(f'/lab-{lab}/handler.php', data)[0], 422)

    def test_zero_is_not_an_empty_field(self):
        for lab in ('08', '09'):
            data = self.payload()
            data.update(name='0', message='0')
            self.assertEqual(self.request(f'/lab-{lab}/handler.php', data)[0], 200)

    def test_handlers_require_post(self):
        for lab in ('08', '09'):
            status, _, headers = self.request(f'/lab-{lab}/handler.php')
            self.assertEqual(status, 405)
            self.assertEqual(headers['Allow'], 'POST')

    def test_error_keeps_other_fields(self):
        data = self.payload()
        data['email'] = 'broken'
        status, html, _ = self.request('/lab-09/handler.php', data)
        self.assertEqual(status, 422)
        self.assertIn('value="Михаил"', html)
        self.assertIn('Обсудим Фрирен?', html)
        self.assertIn('Проверьте e-mail.', html)

    def test_limits_and_unknown_topic(self):
        for key, value in [('name', 'я' * 81), ('message', 'я' * 1001), ('topic', 'unknown')]:
            data = self.payload()
            data[key] = value
            self.assertEqual(self.request('/lab-09/handler.php', data)[0], 422)
        data = self.payload()
        data.update(name='я' * 80, message='я' * 1000)
        self.assertEqual(self.request('/lab-09/handler.php', data)[0], 200)

    def test_keeps_topic_after_error_and_shows_it_on_success(self):
        data = self.payload()
        data.update(topic='meeting', message='   ')
        status, html, _ = self.request('/lab-09/handler.php', data)
        self.assertEqual(status, 422)
        self.assertIn('value="meeting" selected', html)
        self.assertIn('value="reader@example.com"', html)
        data['message'] = 'Когда следующая встреча?'
        status, html, _ = self.request('/lab-09/handler.php', data)
        self.assertEqual(status, 200)
        self.assertIn('Тема: Встреча', html)
        self.assertIn(data['message'], html)


if __name__ == '__main__':
    unittest.main(verbosity=2)
