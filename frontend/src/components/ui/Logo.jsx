import { useId } from 'react';

// Brand mark: gradient squircle with a growth arrow and an AI spark.
// Matches /public/favicon.svg — keep both in sync.
export default function Logo({ size = 40, className = '' }) {
  const gradId = useId();
  return (
    <svg
      width={size}
      height={size}
      viewBox="0 0 48 48"
      fill="none"
      xmlns="http://www.w3.org/2000/svg"
      className={className}
    >
      <defs>
        <linearGradient id={gradId} x1="0" y1="0" x2="48" y2="48" gradientUnits="userSpaceOnUse">
          <stop offset="0" stopColor="#6366f1" />
          <stop offset="1" stopColor="#22d3ee" />
        </linearGradient>
      </defs>
      <rect width="48" height="48" rx="14" fill={`url(#${gradId})`} />
      {/* Growth arrow */}
      <path
        d="M11 32L20 23L26 28.5L37 17.5"
        stroke="white"
        strokeWidth="3.5"
        strokeLinecap="round"
        strokeLinejoin="round"
      />
      <path
        d="M29.5 17H37.5V25"
        stroke="white"
        strokeWidth="3.5"
        strokeLinecap="round"
        strokeLinejoin="round"
      />
      {/* AI spark */}
      <path
        d="M15.5 10L17 13.5L20.5 15L17 16.5L15.5 20L14 16.5L10.5 15L14 13.5L15.5 10Z"
        fill="white"
        fillOpacity="0.9"
      />
    </svg>
  );
}
