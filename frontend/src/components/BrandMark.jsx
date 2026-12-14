export default function BrandMark({ className = '' }) {
  return (
    <img
      className={`brand-mark${className ? ` ${className}` : ''}`}
      src="/logo-mark.svg"
      alt=""
      width="36"
      height="36"
    />
  );
}
