import { useEffect } from 'react';

export default function Seo({ title, description }) {
  useEffect(() => {
    document.title = title ? `${title} · Tech Inclusive Internship Hub` : 'Tech Inclusive Internship Hub';
    const set = (selector, attr, value) => {
      let el = document.head.querySelector(selector);
      if (!el) {
        el = document.createElement('meta');
        const [key, name] = attr;
        el.setAttribute(key, name);
        document.head.appendChild(el);
      }
      el.setAttribute('content', value);
    };
    if (description) {
      set('meta[name="description"]', ['name', 'description'], description);
      set('meta[property="og:title"]', ['property', 'og:title'], title || 'Tech Inclusive Internship Hub');
      set('meta[property="og:description"]', ['property', 'og:description'], description);
    }
  }, [title, description]);
  return null;
}
