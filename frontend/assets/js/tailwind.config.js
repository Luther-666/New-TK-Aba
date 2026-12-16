tailwind.config = {
  theme: {
    extend: {
      colors: {
        sage: {
          50: '#F0FDF4',
          100: '#DCFCE7',
          200: '#BBF7D0',
          300: '#86EFAC',
          400: '#34D399',
          500: '#16A34A',
          600: '#15803D',
          700: '#166534',
          800: '#14532D',
          900: '#17251F',
        },
        cream: '#FFFDF8',
        sun: '#FACC15',
        'sun-soft': '#FEF08A',
        peach: '#FFEDD5',
        accent: {
          500: '#F97316',
          600: '#C2410C',
          700: '#9A3412',
        },
        skybrand: {
          100: '#E0F2FE',
          600: '#0369A1',
          700: '#0C4A6E',
        },
        ink: '#17251F',
        muted: '#4B5C53',
        'muted-brand': '#5B6E64',
      },
      fontFamily: {
        display: ['Nunito', 'system-ui', '-apple-system', 'sans-serif'],
        sans: ['Inter', 'system-ui', '-apple-system', 'sans-serif'],
      },
      borderRadius: {
        sm: '10px',
        md: '16px',
        lg: '24px',
        xl: '32px',
      },
      boxShadow: {
        soft: '0 1px 2px rgba(38,51,44,0.04), 0 8px 24px -12px rgba(38,51,44,0.14)',
        lift: '0 4px 10px rgba(38,51,44,0.06), 0 16px 32px -12px rgba(38,51,44,0.18)',
      },
    },
  },
};
