function inline(text, keyPrefix) {
  const parts = [];
  const pattern = /(\*\*[^*]+\*\*|`[^`]+`|\[[^\]]+\]\(https?:\/\/[^)\s]+\))/g;
  let last = 0;
  let match;
  let index = 0;
  while ((match = pattern.exec(text))) {
    if (match.index > last) parts.push(text.slice(last, match.index));
    const token = match[0];
    if (token.startsWith('**')) {
      parts.push(<strong key={`${keyPrefix}-b-${index}`}>{token.slice(2, -2)}</strong>);
    } else if (token.startsWith('`')) {
      parts.push(<code key={`${keyPrefix}-c-${index}`}>{token.slice(1, -1)}</code>);
    } else {
      const linked = token.match(/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/);
      parts.push(<a key={`${keyPrefix}-a-${index}`} href={linked[2]} target="_blank" rel="noreferrer">{linked[1]}</a>);
    }
    last = match.index + token.length;
    index += 1;
  }
  if (last < text.length) parts.push(text.slice(last));
  return parts;
}

function highlight(code) {
  const escaped = code
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;');
  return escaped.replace(
    /(\/\/.*$|#.*$|\/\*[\s\S]*?\*\/|&quot;.*?&quot;|'.*?'|\b(?:function|const|let|return|if|else|foreach|public|class|import|from|SELECT|FROM|WHERE|JOIN|def|async|await)\b)/gm,
    (token) => `<span class="tok">${token}</span>`,
  );
}

export function Markdown({ source }) {
  const lines = String(source || '').replaceAll('\r\n', '\n').split('\n');
  const blocks = [];
  let paragraph = [];
  let list = null;
  let code = null;
  let codeLang = '';

  function flushParagraph() {
    if (!paragraph.length) return;
    const text = paragraph.join(' ');
    blocks.push(<p key={`p-${blocks.length}`}>{inline(text, `p-${blocks.length}`)}</p>);
    paragraph = [];
  }

  function flushList() {
    if (!list) return;
    const Tag = list.type;
    blocks.push(<Tag key={`l-${blocks.length}`}>{list.items.map((item, index) => <li key={index}>{inline(item, `li-${blocks.length}-${index}`)}</li>)}</Tag>);
    list = null;
  }

  lines.forEach((line) => {
    if (code) {
      if (line.startsWith('```')) {
        const html = highlight(code.join('\n'));
        blocks.push(
          <pre className="code-block" key={`c-${blocks.length}`}>
            <span className="code-lang">{codeLang || 'text'}</span>
            <code dangerouslySetInnerHTML={{ __html: html }} />
          </pre>,
        );
        code = null;
        codeLang = '';
      } else {
        code.push(line);
      }
      return;
    }
    if (line.startsWith('```')) {
      flushParagraph();
      flushList();
      code = [];
      codeLang = line.slice(3).trim();
      return;
    }
    const heading = /^(#{1,3}) (.+)$/.exec(line);
    if (heading) {
      flushParagraph();
      flushList();
      const Tag = `h${heading[1].length + 1}`;
      blocks.push(<Tag key={`h-${blocks.length}`}>{inline(heading[2], `h-${blocks.length}`)}</Tag>);
      return;
    }
    const bullet = /^\s*[-*] (.+)/.exec(line);
    const numbered = /^\s*\d+\. (.+)/.exec(line);
    if (bullet || numbered) {
      flushParagraph();
      const type = bullet ? 'ul' : 'ol';
      if (!list || list.type !== type) {
        flushList();
        list = { type, items: [] };
      }
      list.items.push((bullet || numbered)[1]);
      return;
    }
    if (line.trim() === '') {
      flushParagraph();
      flushList();
      return;
    }
    flushList();
    paragraph.push(line.trim());
  });
  flushParagraph();
  flushList();
  if (code) {
    blocks.push(<pre className="code-block" key="c-open"><code>{code.join('\n')}</code></pre>);
  }
  return <div className="reading">{blocks}</div>;
}
